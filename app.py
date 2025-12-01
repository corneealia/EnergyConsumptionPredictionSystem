from flask import Flask, render_template, request
from model.hybrid_predictor import predict  # Fixed import

app = Flask(__name__)

@app.route('/make_predictions', methods=['GET'])
def make_predictions():
    return render_template('make_predictions.html')

@app.route('/predict', methods=['POST'])
def run_prediction():  # Changed name to avoid conflict
    oil = float(request.form['oil'])
    coal = float(request.form['coal'])
    gas = float(request.form['gas'])

    results = predict(oil, coal, gas)

    return render_template('pred_result.html', result=results)

if __name__ == '__main__':
    app.run(debug=True)
