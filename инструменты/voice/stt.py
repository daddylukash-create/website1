import sys
import os
import subprocess
import tempfile
import wave
import numpy as np

def ensure_wav(path):
    if path.lower().endswith(".wav"):
        return path
    fd, wav_path = tempfile.mkstemp(suffix=".wav")
    os.close(fd)
    cmd = ["ffmpeg", "-y", "-i", path, "-ar", "16000", "-ac", "1", wav_path]
    try:
        subprocess.run(cmd, check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    except FileNotFoundError:
        print("FFmpeg не найден. Установите FFmpeg и добавьте в PATH.")
        sys.exit(1)
    except subprocess.CalledProcessError:
        print("Ошибка конвертации аудио через FFmpeg.")
        sys.exit(1)
    return wav_path

def load_wav_as_numpy(wav_path):
    with wave.open(wav_path, "rb") as wf:
        n_frames = wf.getnframes()
        data = wf.readframes(n_frames)
        audio = np.frombuffer(data, dtype=np.int16).astype(np.float32) / 32768.0
    return audio

def main():
    if len(sys.argv) < 2:
        print("Использование: python stt.py <аудиофайл> [язык] [модель]")
        print("Пример: python stt.py recording.mp3 ru small")
        print("Модели: tiny, base, small, medium, large-v3")
        sys.exit(1)
    audio_path = sys.argv[1]
    lang = sys.argv[2] if len(sys.argv) > 2 else "ru"
    model_size = sys.argv[3] if len(sys.argv) > 3 else "tiny"
    if not os.path.exists(audio_path):
        print(f"Файл не найден: {audio_path}")
        sys.exit(1)
    os.environ.setdefault("HF_HUB_DISABLE_SYMLINKS_WARNING", "1")
    wav_path = ensure_wav(audio_path)
    try:
        from faster_whisper import WhisperModel
        print(f"Загрузка модели {model_size}...")
        model = WhisperModel(model_size, device="cpu", compute_type="int8")
        audio = load_wav_as_numpy(wav_path)
        print("Распознавание...")
        segments, info = model.transcribe(audio, language=lang)
        print(f"Язык: {info.language} (вероятность {info.language_probability:.2f})")
        for seg in segments:
            print(f"[{seg.start:.2f}s -> {seg.end:.2f}s] {seg.text}")
    finally:
        if wav_path != audio_path and os.path.exists(wav_path):
            os.remove(wav_path)

if __name__ == "__main__":
    main()
