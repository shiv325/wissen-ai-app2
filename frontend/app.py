import streamlit as st
import requests
from datetime import datetime, timedelta

API = st.sidebar.text_input('Backend API', 'http://backend:8000')

st.title('Smart Seat Booking System')

if st.button('Initialize system (create users & seats)'):
    r = requests.post(f"{API}/init")
    st.json(r.json())

col1, col2 = st.columns(2)
with col1:
    date = st.date_input('Select date', datetime.now().date())
with col2:
    user_id = st.number_input('Your user id', min_value=1, value=1)

if st.button('Show availability'):
    r = requests.get(f"{API}/availability/{date.isoformat()}")
    if r.status_code == 200:
        data = r.json()
        df = []
        for s in data:
            df.append([s['label'], s['type'], s['status']])
        import pandas as pd
        st.table(pd.DataFrame(df, columns=['Label','Type','Status']))
    else:
        st.error(r.text)

if st.button('Book floating seat'):
    payload = {"user_id": int(user_id), "date": date.isoformat()}
    r = requests.post(f"{API}/book", json=payload)
    if r.status_code == 200:
        st.success(r.json())
    else:
        st.error(r.text)

st.markdown('---')
st.markdown('Notes: Booking cutoff enforced server-side. Floating seats only for exceptions.')
