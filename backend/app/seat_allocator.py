from datetime import datetime, timedelta
from . import models

# Implements batch schedule mapping and helper to check designated days

BATCH_SCHEDULE = {
    'batch1': {
        # week parity 0 = week1, 1 = week2 (in two-week cycle starting arbitrary)
        0: ['mon','tue','wed'],
        1: ['thu','fri']
    },
    'batch2': {
        0: ['thu','fri'],
        1: ['mon','tue','wed']
    }
}


def is_designated_day(batch: models.Batch, target_date: datetime, reference_week_start=None):
    # Determine two-week cycle parity relative to epoch week (ISO week number parity)
    week_num = target_date.isocalendar().week
    parity = week_num % 2
    dow = target_date.strftime('%a').lower()[:3]
    rules = BATCH_SCHEDULE[batch.value]
    allowed = rules.get(parity, [])
    return dow in allowed
