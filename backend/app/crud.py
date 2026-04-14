from sqlalchemy.orm import Session
from datetime import datetime, timedelta
from . import models
from sqlalchemy import select, and_, func


def create_users_and_seats(db: Session, settings):
    # create seats
    existing = db.execute(select(func.count(models.Seat.id))).scalar()
    if existing and existing > 0:
        return

    # create 40 fixed seats and 10 floating seats
    for i in range(1, settings.FIXED_SEATS + 1):
        s = models.Seat(label=f"F-{i}", seat_type=models.SeatType.FIXED)
        db.add(s)
    for i in range(1, settings.FLOATING_SEATS + 1):
        s = models.Seat(label=f"R-{i}", seat_type=models.SeatType.FLOATING)
        db.add(s)
    db.commit()

    # create 80 users across 10 squads, 2 batches
    squads = [f"squad-{i+1}" for i in range(10)]
    uid = 1
    for squad in squads:
        for j in range(8):
            batch = models.Batch.BATCH1 if (uid % 2 == 1) else models.Batch.BATCH2
            user = models.User(name=f"User {uid}", squad=squad, batch=batch)
            db.add(user)
            uid += 1
    db.commit()


def allocate_fixed_seats(db: Session, settings):
    # Assign fixed seats fairly across squads and batches
    users = db.execute(select(models.User).order_by(models.User.squad, models.User.id)).scalars().all()
    fixed_seats = db.execute(select(models.Seat).where(models.Seat.seat_type==models.SeatType.FIXED).order_by(models.Seat.id)).scalars().all()
    # simple round-robin assignment
    idx = 0
    for u in users:
        if idx >= len(fixed_seats):
            break
        fixed_seats[idx].assigned_user = u
        u.fixed_seat = fixed_seats[idx]
        idx += 1
    db.commit()


def get_availability(db: Session, date: str, settings):
    # returns seat statuses for given date
    bookings = db.execute(select(models.Booking).where(models.Booking.date==date, models.Booking.is_cancelled==False)).scalars().all()
    blocks = db.execute(select(models.Block).where(models.Block.expires_at > func.now())).scalars().all()
    booked_seat_ids = {b.seat_id for b in bookings}
    blocked_seat_ids = {b.seat_id for b in blocks}
    seats = db.execute(select(models.Seat)).scalars().all()
    result = []
    for s in seats:
        status = 'available'
        if s.id in booked_seat_ids:
            status = 'booked'
        elif s.id in blocked_seat_ids:
            status = 'blocked'
        result.append({"id": s.id, "label": s.label, "type": s.seat_type.value, "status": status})
    return result


def find_and_book_floating(db: Session, user_id: int, date: str, settings) -> (bool, str, int):
    # find free floating seat and create booking
    # Note: assumes caller holds distributed lock
    # check existing booking
    existing = db.execute(select(models.Booking).where(models.Booking.user_id==user_id, models.Booking.date==date, models.Booking.is_cancelled==False)).scalar_one_or_none()
    if existing:
        return False, 'User already has booking for date', existing.seat_id
    # count floating booked
    floating_seats = db.execute(select(models.Seat).where(models.Seat.seat_type==models.SeatType.FLOATING)).scalars().all()
    booked = db.execute(select(models.Booking).where(models.Booking.date==date, models.Booking.is_cancelled==False, models.Booking.seat_id.in_([s.id for s in floating_seats]))).scalars().all()
    booked_ids = {b.seat_id for b in booked}
    free = [s for s in floating_seats if s.id not in booked_ids]
    if not free:
        return False, 'No floating seats available', None
    seat = free[0]
    booking = models.Booking(user_id=user_id, seat_id=seat.id, date=date)
    db.add(booking)
    db.commit()
    return True, 'Booked', seat.id


def block_seat(db: Session, user_id: int, seat_id: int, expires_at: datetime):
    b = models.Block(user_id=user_id, seat_id=seat_id, expires_at=expires_at)
    db.add(b)
    db.commit()
    return b
