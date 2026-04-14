from sqlalchemy import create_engine
from sqlalchemy.orm import sessionmaker, scoped_session
from .config import get_settings

settings = get_settings()

# Use future style engine
engine = create_engine(settings.DATABASE_URL, future=True)
SessionLocal = scoped_session(sessionmaker(bind=engine, autoflush=False, autocommit=False))

def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()
