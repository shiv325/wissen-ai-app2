from pydantic import BaseModel
from typing import Optional
from enum import Enum

class SeatOut(BaseModel):
    id: int
    label: str
    seat_type: str

    class Config:
        orm_mode = True

class BookingIn(BaseModel):
    user_id: int
    date: str  # yyyy-mm-dd

class BookResult(BaseModel):
    success: bool
    message: str
    seat_id: Optional[int] = None
