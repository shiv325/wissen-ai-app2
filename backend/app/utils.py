from datetime import datetime, time, timedelta
import pytz
from .config import get_settings

settings = get_settings()

CUTOFF_HOUR = 16  # 4 PM previous day


def booking_allowed_for_date(target_date: datetime, now: datetime=None):
    now = now or datetime.now()
    # booking must be made before 16:00 previous day
    prev_day = datetime(target_date.year, target_date.month, target_date.day) - timedelta(days=1)
    cutoff = datetime(prev_day.year, prev_day.month, prev_day.day, CUTOFF_HOUR)
    return now <= cutoff


def today_str():
    return datetime.now().strftime('%Y-%m-%d')
