import os
import json
import PySimpleGUI as sg
from safetensors import safe_open
import numpy as np
import traceback
import base64

class SafeTensorChunker:
    def __init__(self, input_file, output_dir, chunk_size_mb=100):
        self.input_file = os.path.abspath(input_file)
        self.output_dir = os.path.abspath(output_dir)
        self.chunk_size = chunk_size_mb * 1024 * 1024  # Convert to bytes
        self.metadata = []

    def chunk_model(self):
        try:
            os.makedirs(self.output_dir, exist_ok=True)
        except Exception as e:
            yield f"Error creating output directory: {str(e)}"
            return

        try:
            with safe_open(self.input_file, framework="numpy", device="cpu") as f:
                model_keys = list(f.keys())
                total_keys = len(model_keys)
                current_chunk = {}
                current_chunk_size = 0
                chunk_number = 0

                for i, key in enumerate(model_keys):
                    tensor = f.get_tensor(key)
                    tensor_dict = {
                        "dtype": str(tensor.dtype),
                        "shape": tensor.shape,
                        "data": base64.b64encode(tensor.tobytes()).decode('utf-8')
                    }
                    tensor_size = len(json.dumps(tensor_dict).encode('utf-8'))
                    
                    if current_chunk_size + tensor_size > self.chunk_size and current_chunk:
                        try:
                            chunk_filename = self.save_chunk(current_chunk, chunk_number)
                            self.metadata.append({
                                "chunk_number": chunk_number,
                                "filename": chunk_filename,
                                "size": current_chunk_size,
                                "keys": list(current_chunk.keys())
                            })
                            chunk_number += 1
                            current_chunk = {}
                            current_chunk_size = 0
                        except Exception as e:
                            yield f"Error saving chunk {chunk_number}: {str(e)}"
                            return
                    
                    current_chunk[key] = tensor_dict
                    current_chunk_size += tensor_size

                    progress = (i + 1) / total_keys * 100
                    yield progress

                if current_chunk:
                    try:
                        chunk_filename = self.save_chunk(current_chunk, chunk_number)
                        self.metadata.append({
                            "chunk_number": chunk_number,
                            "filename": chunk_filename,
                            "size": current_chunk_size,
                            "keys": list(current_chunk.keys())
                        })
                    except Exception as e:
                        yield f"Error saving final chunk: {str(e)}"
                        return

                self.save_metadata()
            yield 100  # Ensure we reach 100% progress
        except Exception as e:
            yield f"An error occurred: {str(e)}\n{traceback.format_exc()}"

    def save_chunk(self, chunk, chunk_number):
        filename = f"bloom_chunk_{chunk_number:03d}.json"
        filepath = os.path.join(self.output_dir, filename)
        with open(filepath, 'w') as f:
            json.dump(chunk, f)
        return filename

    def save_metadata(self):
        metadata_filename = os.path.join(self.output_dir, "bloom_chunks_metadata.json")
        with open(metadata_filename, 'w') as f:
            json.dump(self.metadata, f, indent=2)

def main():
    sg.theme('DefaultNoMoreNagging')  # Set the theme

    layout = [
        [sg.Text("Select BLOOM SafeTensor file:"), sg.Input(key='-INPUT-'), sg.FileBrowse()],
        [sg.Text("Select output directory:"), sg.Input(key='-OUTPUT-'), sg.FolderBrowse()],
        [sg.Text("Chunk size (MB):"), sg.Input("100", size=(10, 1), key='-CHUNK-')],
        [sg.Button("Start Chunking"), sg.Button("Exit")],
        [sg.ProgressBar(100, orientation='h', size=(20, 20), key='progressbar')],
        [sg.Multiline(size=(60, 10), key='-LOG-', autoscroll=True, disabled=True)]
    ]

    window = sg.Window("BLOOM Model Chunker", layout)

    while True:
        event, values = window.read()
        if event == sg.WINDOW_CLOSED or event == "Exit":
            break
        elif event == "Start Chunking":
            input_file = values['-INPUT-']
            output_dir = values['-OUTPUT-']
            try:
                chunk_size = int(values['-CHUNK-'])
            except ValueError:
                sg.popup_error("Please enter a valid number for chunk size.")
                continue

            if not input_file or not output_dir:
                sg.popup_error("Please select both input file and output directory.")
                continue

            window['-LOG-'].update("Starting chunking process...\n")
            chunker = SafeTensorChunker(input_file, output_dir, chunk_size)
            
            for progress in chunker.chunk_model():
                if isinstance(progress, str):  # Error message
                    window['-LOG-'].update(progress + '\n', append=True)
                    sg.popup_error("An error occurred during chunking. Check the log for details.")
                    break
                window['progressbar'].update(progress)
                window['-LOG-'].update(f"Processing: {progress:.2f}% complete\n", append=True)
                window.refresh()
            else:
                window['-LOG-'].update("Chunking completed successfully!\n", append=True)
                window['-LOG-'].update("Metadata file generated: bloom_chunks_metadata.json\n", append=True)
                sg.popup("Chunking completed successfully!")

    window.close()

if __name__ == "__main__":
    main()