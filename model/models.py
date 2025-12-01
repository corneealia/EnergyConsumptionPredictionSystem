import numpy as np
import pandas as pd
from sklearn.preprocessing import MinMaxScaler
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense
from statsmodels.tsa.arima.model import ARIMA

fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']
arima_orders = {
    'coal_consumption': (1, 1, 1),
    'gas_consumption': (1, 2, 1),
    'oil_consumption': (2, 1, 1)
}

def create_sequences(data, window_size):
    X, y = [], []
    for i in range(window_size, len(data)):
        X.append(data[i-window_size:i])
        y.append(data[i])
    return np.array(X), np.array(y)

def train_models(csv_path="MY_EnergyCons.csv", window_size=3):
    df = pd.read_csv(csv_path)
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    lstm_models = {}
    arima_models = {}
    scalers = {}

    for col in fuel_columns:
        # --- ARIMA ---
        arima_model = ARIMA(df[col], order=arima_orders[col]).fit()
        arima_models[col] = arima_model

        # --- LSTM ---
        scaler = MinMaxScaler()
        scaled = scaler.fit_transform(df[col].values.reshape(-1, 1))
        scalers[col] = scaler

        X_all, y_all = create_sequences(scaled, window_size)
        X_all = X_all.reshape((X_all.shape[0], X_all.shape[1], 1))

        model = Sequential()
        model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
        model.add(Dense(1))
        model.compile(optimizer='adam', loss='mse')
        model.fit(X_all, y_all, epochs=200, verbose=0)

        lstm_models[col] = model

    return df, lstm_models, arima_models, scalers
