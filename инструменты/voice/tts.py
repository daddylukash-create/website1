import sys
import asyncio

async def main():
    if len(sys.argv) < 2:
        print("Использование: python tts.py \"текст\" [выходной_файл.mp3] [голос]")
        print("Пример: python tts.py \"Привет, мир\" output.mp3 ru-RU-SvetlanaNeural")
        sys.exit(1)
    text = sys.argv[1]
    out = sys.argv[2] if len(sys.argv) > 2 else "output.mp3"
    voice = sys.argv[3] if len(sys.argv) > 3 else "ru-RU-SvetlanaNeural"
    import edge_tts
    communicate = edge_tts.Communicate(text, voice)
    await communicate.save(out)
    print(f"Сохранено: {out}")

if __name__ == "__main__":
    asyncio.run(main())
