# Prefiksy błędów generowanych DAO

W `dbConfig.json` wpisz prefiks projektu składający się z dwóch liter i dwukropka, na przykład `"error-prefix": "BP:"`. W modelu XML każda tabela musi mieć prefiks tego projektu i unikalny trzycyfrowy numer, np. `errorPrefix="BP:101"`. Reverse zachowuje istniejący mechanizm numeracji tabel od 101. Prefiksy w starszych konfiguracjach lub XML, które nie spełniają tego formatu, trzeba poprawić przed regeneracją.

Komunikat wygenerowanego DAO ma postać `BP:10105 ...`, natomiast kod liczbowy wyjątku wynosi `10105`. Generator sprawdza poprawność projektu, wszystkich tabel i unikalność prefiksów przed zapisem plików. Jest to kontrola w ramach modelu projektu, bez centralnego rejestru innych aplikacji.
