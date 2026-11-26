# Голосовые инструменты для Windows

## Распознавание речи (STT) — faster-whisper

Установлено: Python 3.12, faster-whisper, ffmpeg.

Запуск:
```
python stt.py recording.wav
```
Скрипт распознаёт речь из аудиофайла и выводит текст.

## Синтез речи (TTS) — edge-tts / pyttsx3

Запуск:
```
python tts.py "Текст для озвучивания" output.mp3
```

## Быстрый голосовой ввод в Windows

Нажмите Win+H — встроенная диктовка Windows. Работает в любом поле ввода, в том числе в OpenCode.

## Голосовой чат с AI в браузере

- ChatGPT: https://chatgpt.com (режим голоса в мобильном/десктоп приложении)
- Claude: https://claude.ai (голосовой ввод через микрофон в браузере)
- Gemini: https://gemini.google.com (голосовой ввод)

## Голосовой ввод в OpenCode

OpenCode не имеет встроенного голосового ввода. Используйте Win+H для диктовки текста в поле промпта.
