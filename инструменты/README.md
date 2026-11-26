# Инструменты разработчика для проекта "Крутая тропа"

Здесь собраны настройки, скрипты и списки рекомендованных расширений/плагинов.

## Что установлено автоматически (25.11.2026)

### Программы
- Python 3.12 (с pip)
- Node.js LTS (с npm)
- Visual Studio Code 1.146.0
- FFmpeg 9.1

### Пакеты Python (голос)
- faster-whisper (распознавание речи)
- edge-tts (синтез речи)
- pyttsx3 (офлайн TTS)

### Пакеты npm (глобально)
- typescript, typescript-language-server
- vscode-langservers-extracted (HTML/CSS/JSON LSP)
- prettier (форматтер)
- eslint (линтер)
- intelephense (PHP LSP для WordPress)

### Расширения VS Code
Список установленных — в `vscode-расширения.md`.

### Настройки OpenCode
- LSP: TypeScript, HTML, CSS, JSON, PHP (intelephense)
- Форматтер: Prettier

### Настройки VS Code
- Тема: One Dark Pro
- Иконки: Material Icon Theme
- Форматирование при сохранении
- Автосохранение при переключении

## Скрипты голоса
- `voice/stt.py` — распознавание речи из аудиофайла
- `voice/tts.py` — синтез речи в MP3
- `voice/README.md` — подробности

## Списки рекомендаций
- `vscode-расширения.md`
- `wordpress-плагины.md`
- `браузерные-расширения.md`

## Как пользоваться голосовым вводом
- Win+H — встроенная диктовка Windows (работает в OpenCode и везде)
- STT-скрипт: `python voice/stt.py запись.wav`
- TTS-скрипт: `python voice/tts.py "текст" ответ.mp3`
