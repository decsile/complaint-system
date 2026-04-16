import asyncio
import os
import requests
import logging

from aiogram import Bot, Dispatcher
from aiogram.types import Message, ReplyKeyboardMarkup, KeyboardButton
from aiogram.filters import CommandStart
from datetime import datetime

BOT_TOKEN = os.getenv("TELEGRAM_BOT_TOKEN")

logging.basicConfig(level=logging.INFO)

bot = Bot(token=BOT_TOKEN)
dp = Dispatcher()

user_states = {}

# ========================
# START
# ========================
@dp.message(CommandStart())
async def start_handler(message: Message):
    user_id = message.from_user.id

    if check_profile_exists(user_id):
        user_states[user_id] = "done"
        await message.answer("Напишите вашу жалобу")
        return

    user_states[user_id] = {"step": "full_name"}

    await message.answer("""👋 Вас приветствует чат-бот.

Пожалуйста, заполните небольшую форму.

✍️ Укажите ваше ФИО:""")


# ========================
# MAIN
# ========================
@dp.message()
async def handle_message(message: Message):
    user_id = message.from_user.id
    state = user_states.get(user_id)

    # ========================
    # ГОТОВЫЙ ПОЛЬЗОВАТЕЛЬ
    # ========================
    if state == "done":
        process_complaint(message, user_id)
        return

    # ========================
    # НЕТ STATE
    # ========================
    if not state:
        if check_profile_exists(user_id):
            user_states[user_id] = "done"
            process_complaint(message, user_id)
            return
        else:
            user_states[user_id] = {"step": "full_name"}
            await message.answer("Введите ФИО")
            return

    # ========================
    # ФИО
    # ========================
    if state.get("step") == "full_name":
        state["full_name"] = message.text
        state["step"] = "birth_date"

        await message.answer("📅 Дата рождения (ДД.ММ.ГГГГ):")
        return

    # ========================
    # ДАТА
    # ========================
    if state.get("step") == "birth_date":
        try:
            parsed = datetime.strptime(message.text, "%d.%m.%Y")
            state["birth_date"] = parsed.strftime("%Y-%m-%d")
            state["step"] = "phone"

            kb = ReplyKeyboardMarkup(
                keyboard=[[KeyboardButton(text="Поделиться номером", request_contact=True)]],
                resize_keyboard=True
            )

            await message.answer("📱 Поделитесь номером:", reply_markup=kb)

        except ValueError:
            await message.answer("❌ Формат: ДД.ММ.ГГГГ\nНапример: 25.12.1990")

        return

    # ========================
    # ТЕЛЕФОН
    # ========================
    if message.contact:
        state["phone"] = message.contact.phone_number

        try:
            requests.post(
                "http://app:8000/api/profile",
                json={
                    "telegram_id": user_id,
                    "full_name": state.get("full_name"),
                    "birth_date": state.get("birth_date"),
                    "phone": state.get("phone"),
                }
            )
        except Exception as e:
            logging.error(e)

        user_states[user_id] = "done"

        await message.answer("📝 Опишите вашу проблему:")
        return

    await message.answer("Используйте кнопку для отправки номера")


# ========================
# ОБРАБОТКА ЖАЛОБЫ
# ========================
def process_complaint(message: Message, user_id: int):
    try:
        response = requests.post(
            "http://app:8000/api/messages",
            json={
                "user_id": user_id,
                "text": message.text
            }
        )

        if response.status_code != 200:
            logging.error(response.text)
            return

        data = response.json()

        # 💥 ключевая логика
        if data.get("is_new"):
            complaint_id = data.get("complaint_id")

            asyncio.create_task(
                message.answer(
                    f"📌 Ваша заявка №{complaint_id} зарегистрирована.\n\n"
                    f"Вы можете дополнить её, отправляя сообщения ниже."
                )
            )

    except Exception as e:
        logging.error(f"MSG ERROR: {e}")


# ========================
# CHECK PROFILE
# ========================
def check_profile_exists(user_id):
    try:
        response = requests.get(f"http://app:8000/api/profile/{user_id}")

        if response.status_code == 200:
            return response.json().get("exists", False)

    except Exception as e:
        logging.error(e)

    return False


# ========================
# MAIN
# ========================
async def main():
    await dp.start_polling(bot)


if __name__ == "__main__":
    asyncio.run(main())