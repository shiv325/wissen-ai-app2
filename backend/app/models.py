from sqlalchemy import Column, Integer, String, DateTime, Enum, ForeignKey, Boolean
from sqlalchemy.orm import declarative_base, relationship
from sqlalchemy.sql import func
import enum

Base = declarative_base()

class SeatType(enum.Enum):
    FIXED = "fixed"
    FLOATING = "floating"

class Batch(enum.Enum):
    BATCH1 = "batch1"
    BATCH2 = "batch2"

class User(Base):
    __tablename__ = 'users'
    id = Column(Integer, primary_key=True)
    name = Column(String(100), nullable=False)
    squad = Column(String(100), nullable=False)
    batch = Column(Enum(Batch), nullable=False)
    fixed_seat_id = Column(Integer, ForeignKey('seats.id'), nullable=True)
    fixed_seat = relationship('Seat', back_populates='assigned_user', uselist=False)

class Seat(Base):
    __tablename__ = 'seats'
    id = Column(Integer, primary_key=True)
    label = Column(String(50), nullable=False)
    seat_type = Column(Enum(SeatType), nullable=False)
    assigned_user = relationship('User', back_populates='fixed_seat')

class Booking(Base):
    __tablename__ = 'bookings'
    id = Column(Integer, primary_key=True)
    user_id = Column(Integer, ForeignKey('users.id'))
    seat_id = Column(Integer, ForeignKey('seats.id'))
    date = Column(String(20), nullable=False)  # ISO date yyyy-mm-dd
    created_at = Column(DateTime(timezone=True), server_default=func.now())
    is_cancelled = Column(Boolean, default=False)

class Block(Base):
    __tablename__ = 'blocks'
    id = Column(Integer, primary_key=True)
    user_id = Column(Integer, ForeignKey('users.id'))
    seat_id = Column(Integer, ForeignKey('seats.id'))
    expires_at = Column(DateTime(timezone=True), nullable=False)
    created_at = Column(DateTime(timezone=True), server_default=func.now())
