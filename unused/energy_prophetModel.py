from prophet import Prophet
from sklearn.metrics import mean_squared_error
import matplotlib.pyplot as plt
import pandas as pd
import numpy as np

# Load your dataset
df = pd.read_csv("MY_EnergyCons.csv")
df['year'] = pd.to_datetime(df['year'], format='%Y')

# Initialize a dictionary for RMSE results
rmse_results = {}

plt.figure(figsize=(18, 12))

# Prophet model per energy type
for i, col in enumerate(['coal_consumption', 'gas_consumption', 'oil_consumption'], 1):
    df_prophet = df[['year', col]].rename(columns={'year': 'ds', col: 'y'})

    # Train-test split (80/20)
    train_size = int(len(df_prophet) * 0.8)
    train = df_prophet[:train_size]
    test = df_prophet[train_size:]

    # Fit Prophet model
    model = Prophet(yearly_seasonality=False, daily_seasonality=False, weekly_seasonality=False)
    model.fit(train)

    # Forecast
    future = model.make_future_dataframe(periods=len(test), freq='Y')
    forecast = model.predict(future)

    # Debugging: Check if forecast is generated
    print(f"Forecast for {col}:")
    print(forecast.head())  # Print the first few rows to check if forecast is generated correctly

    # Merge forecast with test to align ds values
    forecast_aligned = pd.merge(test[['ds', 'y']], forecast[['ds', 'yhat']], on='ds', how='left')

    # Debugging: Print the shape before and after dropping NaNs
    print(f"Forecast Aligned shape before dropping NaNs for {col}: {forecast_aligned.shape}")

    # Drop NaN values from forecast_aligned to ensure no NaNs are passed to mean_squared_error
    forecast_aligned = forecast_aligned.dropna(subset=['y', 'yhat'])

    # Debugging: Check if the dataframe became empty after dropping NaNs
    print(f"Forecast Aligned shape after dropping NaNs for {col}: {forecast_aligned.shape}")
    
    # If the DataFrame is empty after dropping NaNs, skip RMSE calculation and plotting
    if forecast_aligned.shape[0] == 0:
        print(f"Skipping RMSE calculation and plotting for {col} because the DataFrame is empty after dropping NaNs.")
        continue

    # Calculate RMSE
    rmse = np.sqrt(mean_squared_error(forecast_aligned['y'], forecast_aligned['yhat']))
    rmse_results[col] = rmse

    # Plotting
    plt.subplot(3, 1, i)
    plt.plot(train['ds'], train['y'], label='Train')
    plt.plot(test['ds'], test['y'], label='Actual')
    plt.plot(test['ds'], forecast_aligned['yhat'], label='Forecast (Prophet)', color='red')
    plt.title(f'{col.replace("_", " ").title()} Forecast with Prophet (RMSE: {rmse:.2f})')
    plt.xlabel('Year')
    plt.ylabel(col.replace("_consumption", "").capitalize())
    plt.legend()
    plt.grid(True)

plt.tight_layout()
plt.show()

# Print RMSE results
print("RMSE Results:")
for key, value in rmse_results.items():
    print(f"{key}: {value:.2f}")
