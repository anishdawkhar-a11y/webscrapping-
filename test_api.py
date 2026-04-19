import requests
import json

url = "https://real-time-amazon-data.p.rapidapi.com/product-offers"
querystring = {"asin": "B09SM24S8C", "country": "US", "limit": "100", "page": "1"}

headers = {
    "Content-Type": "application/json",
    "x-rapidapi-host": "real-time-amazon-data.p.rapidapi.com",
    "x-rapidapi-key": "b972e612fcmsh1d980aa8345c616p16e017jsnba8b940caf92"
}

response = requests.get(url, headers=headers, params=querystring)
print("Status Code:", response.status_code)
print("Response JSON:")
try:
    print(json.dumps(response.json(), indent=2))
except Exception:
    print(response.text)
