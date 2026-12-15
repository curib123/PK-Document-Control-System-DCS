# PK DCS motion tutorial

Open [the chapter menu](../../../docs/system-documentation/PK_DCS_Complete_Tutorial.html) in a browser, or play [the video](../../../docs/system-documentation/PK_DCS_Complete_Tutorial.mp4) directly. Keep these two files together. The menu uses local video, inline artwork and a searchable transcript. The MP4 includes spoken English, visible captions and chapter markers.

## Record the examples

The checked-in examples allow a rebuild without a database. To update them, use the same local PHP, MariaDB and Edge setup as [the guide capture](../README.md). Run these commands from the repository root in PowerShell.

~~~powershell
python -X utf8 tools/documentation/capture_guide.py
python -X utf8 tools/documentation/tutorial/capture.py
~~~

The first command refreshes the shared guide images. The second records the training scenarios in a disposable copy of the app. It creates a Scan Editor role, adds a training user, assigns the role to Josephine and publishes a new Softcopy Create draft. It submits all 13 actions, approves them in separate browser sessions, downloads the editable template, dispatches and accepts the hardcopy and checks the resulting records. The example workflow is configurable. The supplier revision uses a separate unlocked record.

## Render and review

Use an isolated Python environment with the dependencies in requirements.txt. The film uses the existing brand mark and Poppins fonts from public/assets. The local Kokoro voice engine uses the [quantized model](https://github.com/thewh1teagle/kokoro-onnx/releases/download/model-files-v1.0/kokoro-v1.0.int8.onnx) and [voice pack](https://github.com/thewh1teagle/kokoro-onnx/releases/download/model-files-v1.0/voices-v1.0.bin). Place both in the build directory below. No speech or screenshots need to be sent to a service.

~~~powershell
$env:PK_VIDEO = Join-Path $env:TEMP 'pk-dcs-tutorial'
New-Item -Type Directory -Force -Path $env:PK_VIDEO
python -m pip install -r tools/documentation/tutorial/requirements.txt
python -X utf8 tools/documentation/tutorial/sound.py
python -X utf8 tools/documentation/tutorial/film.py
python -X utf8 tools/documentation/tutorial/player.py
python -X utf8 tools/documentation/tutorial/verify.py
~~~

Edit lesson.py for the script and field names. The sound pass times the cues from the actual voice clips. The renderer draws vector scenes and animated camera moves around the captured fields. Adjust PK_RENDER_JOBS to control the number of simultaneous chapter encoders. The verification pass checks the complete decode, speech levels, chapter times and offline browser controls at desktop and phone widths.

After review, copy the matching MP4 and HTML from the build directory to docs/system-documentation. Run the same verification script with docs/system-documentation as its argument to check the published files.
