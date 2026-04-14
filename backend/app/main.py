from fastapi import FastAPI, Depends, HTTPException
from .database import get_db, engine
from . import models, crud
from .config import get_settings
from sqlalchemy import text
from sqlalchemy.exc import IntegrityError
from fastapi.middleware.cors import CORSMiddleware
from datetime import datetime, timedelta
import redis
import os

settings = get_settings()
models.Base.metadata.create_all(bind=engine)

app = FastAPI(title="Smart Seat Booking System")
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["*"],
    allow_headers=["*"],
)

redis_url = os.getenv('REDIS_URL', settings.REDIS_URL)
redis_client = redis.Redis.from_url(redis_url)

LOCK_PREFIX = 'seat_lock:'

@app.post('/init')
def init(db=Depends(get_db)):
    crud.create_users_and_seats(db, settings)
    crud.allocate_fixed_seats(db, settings)
    return {"msg": "Initialized users and seats"}

@app.get('/availability/{date}')
def availability(date: str, db=Depends(get_db)):
    data = crud.get_availability(db, date, settings)
    return data

@app.post('/book')
def book(data: dict, db=Depends(get_db)):
    # data: {user_id, date}
    user_id = data.get('user_id')
    date = data.get('date')
    # cutoff check
    target_date = datetime.strptime(date, '%Y-%m-%d')
    from .utils import booking_allowed_for_date
    if not booking_allowed_for_date(target_date):
        raise HTTPException(status_code=400, detail='Booking cutoff passed')
    lock_key = LOCK_PREFIX + date
    have_lock = redis_client.set(lock_key, '1', nx=True, ex=5)
    if not have_lock:
        raise HTTPException(status_code=429, detail='Try again')
    try:
        success, msg, seat_id = crud.find_and_book_floating(db, user_id, date, settings)
        if not success:
            raise HTTPException(status_code=400, detail=msg)
        return {"success": True, "message": msg, "seat_id": seat_id}
    finally:
        redis_client.delete(lock_key)

@app.post('/block')
def block(payload: dict, db=Depends(get_db)):
    user_id = payload.get('user_id')
    seat_id = payload.get('seat_id')
    expires_in = payload.get('expires_in_minutes', 15)
    expires_at = datetime.utcnow() + timedelta(minutes=expires_in)
    b = crud.block_seat(db, user_id, seat_id, expires_at)
    return {"id": b.id, "expires_at": b.expires_at.isoformat()}

@app.post('/allocate')
def allocate(db=Depends(get_db)):
    crud.allocate_fixed_seats(db, settings)
    return {"msg": "Allocated fixed seats"}
