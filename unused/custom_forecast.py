import numpy as np
import pandas as pd
from hybrid_models import train_models

def get_user_input():
    print("Enter current consumption values:")
    coal = float(input("Coal consumption: "))
    gas = float(input("Gas consumption: "))
    oil = float(input("Oil consumption: "))
    years = int(input("Number of years to forecast (1-5): "))
    if years < 1 or years > 5:
        print("Invalid input for years, defaulting to 5.")
        years = 5
    return {'coal_consumption': coal, 'gas_consumption': gas, 'oil_consumption': oil, 'years': years}

def forecast_custom_input(user_input, train_df, arima_models, lstm_models, scalers, window_size, fuel_columns):
    forecast_results = {}

    for fuel in fuel_columns:
        scaler = scalers[fuel]
        lstm_model = lstm_models[fuel]
        arima_model = arima_models[fuel]

        # Extend train series with user input as last known point
        extended_series = pd.concat([train_df[fuel], pd.Series([user_input[fuel]])], ignore_index=False)

        # Determine frequency and create datetime index
        freq = pd.infer_freq(train_df.index)
        if freq is None:
            freq = 'Y'  # fallback to yearly

        last_train_index = train_df.index[-1]
        extended_series_datetime = extended_series.copy()
        extended_series_datetime.index = pd.date_range(start=last_train_index + pd.DateOffset(years=1), periods=len(extended_series), freq=freq)


        # Safe to get last date now
        last_date = extended_series_datetime.index[-1]
        new_dates = pd.date_range(start=last_date, periods=user_input['years'] + 1, freq=freq)[1:]

        # Prepare scaled data for LSTM input
        scaled_series = scaler.transform(extended_series.values.reshape(-1, 1))

        # Prepare initial LSTM input sequence (last window_size points)
        lstm_input = scaled_series[-window_size:].reshape(1, window_size, 1)

        lstm_preds = []
        for _ in range(user_input['years']):
            pred = lstm_model.predict(lstm_input, verbose=0)
            lstm_preds.append(pred[0][0])
            # Slide window by 1: append new pred, remove oldest
            lstm_input = np.concatenate([lstm_input[:, 1:, :], pred.reshape(1, 1, 1)], axis=1)

        # Inverse scale LSTM predictions
        lstm_preds_inv = scaler.inverse_transform(np.array(lstm_preds).reshape(-1, 1)).flatten()

        # ARIMA forecast
        arima_forecast = arima_model.append(extended_series_datetime).forecast(steps=user_input['years'])
        arima_forecast.index = new_dates

        # Combine hybrid forecast
        hybrid_forecast = (lstm_preds_inv + arima_forecast.values) / 2
        forecast_results[fuel] = pd.Series(hybrid_forecast, index=new_dates)

    return forecast_results


def main():
    print("Training or loading models, please wait...")
    train_df, arima_models, lstm_models, scalers, window_size, fuel_columns = train_models()
    user_input = get_user_input()
    results = forecast_custom_input(user_input, train_df, arima_models, lstm_models, scalers, window_size, fuel_columns)

    print("\nForecast results:")
    for fuel, series in results.items():
        print(f"\n{fuel}:")
        for date, value in series.items():
            print(f"{date.strftime('%Y-%m-%d')}: {value:.2f}")

if __name__ == "__main__":
    main()
