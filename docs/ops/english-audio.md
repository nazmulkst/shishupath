# English lesson audio: making the clips

Each English and English Grammar lesson has a "শুনি ও বলি" (listen and say) block. It holds 4 to 8
English lines, and each line has its own short MP3 clip. A free computer voice
makes the clips **once, on a staff computer**: Piper, a voice program that runs
on that computer, with its British English voice **cori**. Nothing is sent to
any website. The clips are saved next to the lessons and committed to GitHub.
The live site never makes clips.

## The voice and its licence

- Voice: `en_GB-cori-high`, a British English woman's voice by Bryce Beattie.
  It was trained only on LibriVox recordings, which are public domain, and its
  model card gives its licence as **public domain**. So the clips may be
  published on the site.
  [Model card](https://huggingface.co/rhasspy/piper-voices/blob/main/en/en_GB/cori/high/MODEL_CARD)
- Program: [Piper](https://github.com/OHF-Voice/piper1-gpl) (GPL-3.0). It is
  used only to make the files and is never shipped with the site.
- Thanks to LibriVox, its readers and Bryce Beattie.
- Don't swap in another Piper voice without checking its licence. Several
  voices are not allowed for public use (for example `alan` and `semaine`).

## 1. Set up the computer (once)

You need Python 3.9 or newer, and `lame` (on a Mac: `brew install lame`).

```
python3 -m venv ~/piper
~/piper/bin/pip install piper-tts
mkdir -p ~/piper-voices && cd ~/piper-voices
for f in en_GB-cori-high.onnx en_GB-cori-high.onnx.json MODEL_CARD; do
  curl -fLO "https://huggingface.co/rhasspy/piper-voices/resolve/main/en/en_GB/cori/high/$f"
done
```

Then put these in the `.env` of that computer, with your own home folder:

```
PIPER_COMMAND=/Users/<you>/piper/bin/piper
PIPER_VOICE=/Users/<you>/piper-voices/en_GB-cori-high.onnx
```

Optional settings:
- `PIPER_LENGTH_SCALE` sets the speed. The default `1.15` is a little slower,
  for children.
- `LAME_COMMAND` is the path to `lame`.

If you change the voice or the speed, delete the `audio` folders and make every
clip again, so all lessons sound the same.

## 2. Make the clips

```
php artisan shishupath:make-audio --dry-run   # which clips are missing
php artisan shishupath:make-audio             # make them
```

- A clip is named after its English words, in `{unit}/audio/`. If a line's
  words change, it needs a new clip. The old one is reported as unused;
  delete unused clips with `--prune`.
- Clips are one channel at 32 kbps, a few kilobytes each. A clip that would
  be too big or too slow for a cheap phone (over 150 KB, 64 kbps or 30
  seconds) is not saved.
- `php artisan test --filter=EnglishLessonFilesTest` and
  `--filter=GrammarLessonFilesTest` fail until every line has its clip.

Commit the new MP3 files with the lesson change.

## 3. Bring them in and review

On the server, `php artisan shishupath:import-lessons` stores each clip and
puts it on its line. The lesson goes back to "in review".

The reviewer plays every clip on a phone before publishing (see
[content-review.md](../content-review.md)) and ticks "I listened to every
clip". A lesson can't be published while a line has no clip.

If a clip sounds wrong, change the line's words in the file, or a staff member
records a clip and uploads it to that line in the admin panel. A lesson
edited in the admin panel is no longer changed by the import.
