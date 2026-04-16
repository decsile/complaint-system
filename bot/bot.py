import asyncio
import os
import logging
import tempfile

from aiogram import Bot, Dispatcher
from aiogram.types import Message, ReplyKeyboardMarkup, KeyboardButton, ReplyKeyboardRemove
from aiogram.filters import CommandStart

import aiohttp

BOT_TOKEN = os.getenv("TELEGRAM_BOT_TOKEN")
API_URL = "http://app:8000/api"
CHANNEL_ID = "-1003950967106"

logging.basicConfig(level=logging.INFO)

bot = Bot(token=BOT_TOKEN)
dp = Dispatcher()

user_states = {}

MAX_FILE_SIZE = 10 * 1024 * 1024  # 10MB


# ========================
# START
# ========================
@dp.message(CommandStart())
async def start_handler(message: Message):
    user_id = message.from_user.id

    # 👉 если уже в процессе регистрации — не сбрасываем
    if user_states.get(user_id) and user_states[user_id] != "done":
        await message.answer("Продолжим заполнение. Введите данные 👇")
        return

    # 👉 просто начинаем регистрацию
    user_states[user_id] = {"step": "full_name"}

    await message.answer(
        "Здравствуйте, Вы обратились в вирутальную приемную Министерства здравоохранения Республики Беларусь.\n\n❗ Заполните, пожалуйста, данные для обратной связи.\n\n"
        "✍️ Введите ФИО:"
    )

# ========================
# TEXT HANDLER
# ========================
@dp.message(lambda m: m.text)
async def handle_text(message: Message):
    user_id = message.from_user.id
    state = user_states.get(user_id)

    # 👉 если в регистрации — обрабатываем регистрацию
    if isinstance(state, dict):

        if state.get("step") == "full_name":
            state["full_name"] = message.text
            state["step"] = "phone"

            kb = ReplyKeyboardMarkup(
                keyboard=[[KeyboardButton(text="📱 Поделиться номером", request_contact=True)]],
                resize_keyboard=True
            )

            await message.answer(
                "📱 Укажите номер телефона:",
                reply_markup=kb
            )
            return

        if state.get("step") == "phone":
            state["phone"] = message.text
            await finish_registration(message, user_id, state)
            return

    # 👉 ВСЕГДА считаем это жалобой
    await process_complaint(message, user_id)

# ========================
# CONTACT HANDLER
# ========================
@dp.message(lambda m: m.contact)
async def handle_contact(message: Message):
    user_id = message.from_user.id
    state = user_states.get(user_id)

    logging.info(f"CONTACT RECEIVED: {message.contact}")

    if not state or state.get("step") != "phone":
        await message.answer("Сначала пройдите регистрацию")
        return

    state["phone"] = message.contact.phone_number

    await send_json("/profile", {
        "telegram_id": user_id,
        "full_name": state.get("full_name"),
        "phone": state.get("phone"),
    })

    user_states[user_id] = "done"

    await finish_registration(message, user_id, state)

# ========================
# FILE HANDLER
# ========================
@dp.message(lambda m: m.photo or m.document or m.video)
async def handle_files(message: Message):
    user_id = message.from_user.id

    await process_complaint(message, user_id)


async def send_get(endpoint):
    async with aiohttp.ClientSession() as session:
        async with session.get(f"{API_URL}{endpoint}") as resp:

            if resp.status != 200:
                text = await resp.text()
                logging.error(f"GET {endpoint} failed: {resp.status} {text}")
                return None

            try:
                return await resp.json()
            except Exception:
                text = await resp.text()
                logging.error(f"Invalid JSON response: {text}")
                return None
# ========================
# PROCESS MESSAGE
# ========================
async def process_complaint(message: Message, user_id: int):
    text = message.text or message.caption or ""

    files = await extract_files_streaming(message)

    # 👉 получаем профиль
    user_data = await send_get(f"/profile/{user_id}")
    profile = user_data.get("profile") if user_data else None

    # 👉 сначала канал
    await send_to_channel(message, text, profile)

    # 👉 потом API
    response = await send_multipart(user_id, text, files)

    if not response:
        return

    if response.get("is_new"):
        await message.answer("📌 Ваше обращение зарегистрировано.")

    is_complete = await is_profile_complete(user_id)
    state = user_states.get(user_id)

    if not is_complete and not isinstance(state, dict):
        user_states[user_id] = {"step": "full_name"}

        await message.answer(
            "❗ Чтобы мы могли связаться с вами, заполните данные.\n\n"
            "✍️ Введите ФИО:"
        )

# ========================
# FILE EXTRACTION (STREAM)
# ========================
async def extract_files_streaming(message: Message):
    result_files = []

    if message.photo:
        logging.info("PHOTO DETECTED")

    if message.document:
        logging.info("DOCUMENT DETECTED")

    if message.video:
        logging.info("VIDEO DETECTED")

    async def download(file_id, filename, mime):
        file = await bot.get_file(file_id)

        url = f"https://api.telegram.org/file/bot{BOT_TOKEN}/{file.file_path}"

        temp = tempfile.NamedTemporaryFile(delete=False)

        async with aiohttp.ClientSession() as session:
            async with session.get(url) as resp:
                size = 0

                async for chunk in resp.content.iter_chunked(1024):
                    size += len(chunk)

                    if size > MAX_FILE_SIZE:
                        temp.close()
                        os.unlink(temp.name)
                        raise Exception("File too large")

                    temp.write(chunk)

        temp.close()

        return ("attachments[]", (filename, open(temp.name, "rb"), mime, temp.name))

    try:
        if message.photo:
            photo = message.photo[-1]
            result_files.append(
                await download(photo.file_id, "image.jpg", "image/jpeg")
            )

        if message.document:
            doc = message.document
            result_files.append(
                await download(doc.file_id, doc.file_name, doc.mime_type)
            )

        if message.video:
            vid = message.video
            result_files.append(
                await download(vid.file_id, "video.mp4", "video/mp4")
            )

    except Exception as e:
        logging.error(f"FILE ERROR: {e}")

    return result_files


# ========================
# SEND MULTIPART
# ========================
async def send_multipart(user_id, text, files):
    logging.info(f"SENDING FILES: {len(files)}")

    data = aiohttp.FormData()

    data.add_field("telegram_id", str(user_id))
    data.add_field("text", text or "")

    temp_files = []

    for field, (filename, file_obj, mime, temp_path) in files:
        data.add_field(field, file_obj, filename=filename, content_type=mime)
        temp_files.append((file_obj, temp_path))

    async with aiohttp.ClientSession() as session:
        async with session.post(f"{API_URL}/messages", data=data) as resp:
            response_data = await resp.json()

    # cleanup temp files
    for f, path in temp_files:
        f.close()
        os.unlink(path)

    return response_data


# ========================
# SEND JSON
# ========================
async def send_json(endpoint, payload):
    async with aiohttp.ClientSession() as session:
        async with session.post(f"{API_URL}{endpoint}", json=payload) as resp:
            return await resp.json()

async def finish_registration(message: Message, user_id: int, state: dict):
    await send_json("/profile", {
        "telegram_id": user_id,
        "full_name": state.get("full_name"),
        "phone": state.get("phone"),
    })

    user_states[user_id] = "done"

    await message.answer(
        "✅ Ваши данные сохранены! \n Теперь Вы можете оставить обращение:",
        reply_markup=ReplyKeyboardRemove()
    )

async def send_to_channel(message: Message, text: str, user_data: dict = None):
    user_info = (f"")
#     (
#         f"\n\n👤 ID: {message.from_user.id}"
#         f"\n📛 Username: @{message.from_user.username}"
#     )

    if user_data:
        user_info += (
            f"\n🧾 ФИО: {user_data.get('full_name')}"
            f"\n📱 Телефон: {user_data.get('phone')}"
        )

    caption = f"{text}{user_info}"

    if message.photo:
        await bot.send_photo(
            chat_id=CHANNEL_ID,
            photo=message.photo[-1].file_id,
            caption=caption
        )

    elif message.document:
        await bot.send_document(
            chat_id=CHANNEL_ID,
            document=message.document.file_id,
            caption=caption
        )

    elif message.video:
        await bot.send_video(
            chat_id=CHANNEL_ID,
            video=message.video.file_id,
            caption=caption
        )

    else:
        await bot.send_message(
            chat_id=CHANNEL_ID,
            text=caption
        )

async def is_profile_complete(user_id):
    data = await send_json(f"/profile/{user_id}", {})

    if not data:
        return False

    profile = data.get("profile")

    if not profile:
        return False

    return bool(profile.get("full_name") and profile.get("phone"))

# ========================
# MAIN
# ========================
async def main():
    await dp.start_polling(bot)


if __name__ == "__main__":
    asyncio.run(main())