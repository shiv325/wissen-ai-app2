import os
from dotenv import load_dotenv
from functools import lru_cache

load_dotenv()

class Settings:
    DATABASE_URL: str = os.getenv('DATABASE_URL', 'sqlite:///./seat_booking.db')
    REDIS_URL: str = os.getenv('REDIS_URL', 'redis://localhost:6379/0')
    SECRET_KEY: str = os.getenv('SECRET_KEY', 'change-me')
    TIMEZONE: str = os.getenv('TIMEZONE', 'UTC')
    OFFICE_CAPACITY: int = 50
    FIXED_SEATS: int = 40
    FLOATING_SEATS: int = 10
    TOTAL_EMPLOYEES: int = 80

@lru_cache()
def get_settings():
    return Settings()
