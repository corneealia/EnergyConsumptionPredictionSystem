import pandas as pd
import numpy as np
from statsmodels.tsa.arima.model import ARIMA
from sklearn.preprocessing import MinMaxScaler
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense

# Columns to forecast
fuel_columns = ['coal_consumption', 'gas_consumption', 'oil_consumption']

def create_sequences(data, window):
    X, y = [], []
    for j in range(window, len(data)):
        X.append(data[j-window:j])
        y.append(data[j])
    return np.array(X), np.array(y)

def train_models():
    # Load and preprocess data
    df = pd.read_csv("MY_EnergyCons.csv")
    df['year'] = pd.to_datetime(df['year'], format='%Y')
    df.set_index('year', inplace=True)

    train_size = int(len(df) * 0.8)
    train_df = df.iloc[:train_size]

    arima_orders = {
        'coal_consumption': (1, 1, 1),
        'gas_consumption': (1, 2, 1),
        'oil_consumption': (2, 1, 1)
    }

    window_size = 3
    arima_models = {}
    lstm_models = {}
    scalers = {}

    for col in fuel_columns:
        train = train_df[col]

        # Train ARIMA
        order = arima_orders[col]
        arima_model = ARIMA(train, order=order).fit()
        arima_models[col] = arima_model

        # Train LSTM
        scaler = MinMaxScaler()
        scaled = scaler.fit_transform(train.values.reshape(-1, 1))

        X, y = create_sequences(scaled, window_size)
        X = X.reshape((X.shape[0], X.shape[1], 1))

        lstm_model = Sequential()
        lstm_model.add(LSTM(64, activation='relu', input_shape=(window_size, 1)))
        lstm_model.add(Dense(1))
        lstm_model.compile(optimizer='adam', loss='mse')
        lstm_model.fit(X, y, epochs=200, verbose=0)

        lstm_models[col] = lstm_model
        scalers[col] = scaler

    return train_df, arima_models, lstm_models, scalers, window_size, fuel_columns

if __name__ == "__main__":
    train_models()
