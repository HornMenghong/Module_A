<?php
session_start();
?>
<!DOCTYPE html>
    <html>
    <head>
        <title>File Upload</title>
    </head>
        <body>
        <h2>File Upload</h2>
        <input type="file" id="fileInput" multiple>
        <br><br>
        <div id="dropArea">Drag and drop files here</div>
        <br>
        <div id="fileList"></div>
        <br>
        <button onclick="startUpload()">Start Upload</button>
        <button onclick="pauseUpload()">Pause</button>
        <button onclick="resumeUpload()">Resume</button>

        <script>
        let selectedFiles = [];
        let paused = false;
        let uploading = false;

        document.getElementById("fileInput").addEventListener("change", function() {
            selectedFiles = Array.from(this.files);
            showFiles();
        });

        let dropArea = document.getElementById("dropArea");

        dropArea.addEventListener("dragover", function(event) {
            event.preventDefault();
        });

        dropArea.addEventListener("drop", function(event) {
            event.preventDefault();
            selectedFiles = Array.from(event.dataTransfer.files);
            showFiles();
        });

        function showFiles() {
            let fileList = document.getElementById("fileList");
            fileList.innerHTML = "";

            selectedFiles.forEach(function(file, index) {
                let div = document.createElement("div");

                div.innerHTML = `
                    <p>${file.name} - ${formatSize(file.size)}</p>
                    <p>Progress: <span id="progress-${index}">0%</span></p>
                    <img id="preview-${index}" width="100" style="display:none;">
                `;

                fileList.appendChild(div);

                if (file.type.startsWith("image/")) {
                    let reader = new FileReader();

                    reader.onload = function(event) {
                        let image = document.getElementById("preview-" + index);
                        image.src = event.target.result;
                        image.style.display = "block";
                    };

                    reader.readAsDataURL(file);
                }
            });
        }

        function formatSize(bytes) {
            if (bytes < 1024) {
                return bytes + " Bytes";
            }

            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(2) + " KB";
            }

            return (bytes / (1024 * 1024)).toFixed(2) + " MB";
        }

        function sleep(milliseconds) {
            return new Promise(function(resolve) {
                setTimeout(resolve, milliseconds);
            });
        }

        async function startUpload() {
            if (selectedFiles.length === 0) {
                alert("Please select a file first.");
                return;
            }

            if (uploading) {
                alert("Upload is already running.");
                return;
            }

            paused = false;
            uploading = true;

            for (let i = 0; i < selectedFiles.length; i++) {
                let success = await uploadFile(selectedFiles[i], i);

                if (!success) {
                    uploading = false;
                    return;
                }
            }

            uploading = false;
            alert("All files uploaded!");
        }

        async function uploadFile(file, index) {
            let chunkSize = 256 * 1024;
            let totalChunks = Math.ceil(file.size / chunkSize);
            let fileId = Date.now() + "_" + index;

            for (let chunkNumber = 0; chunkNumber < totalChunks; chunkNumber++) {
                while (paused) {
                    document.getElementById("progress-" + index).innerText = "Paused";
                    await sleep(500);
                }

                let start = chunkNumber * chunkSize;
                let end = Math.min(start + chunkSize, file.size);
                let chunk = file.slice(start, end);

                let formData = new FormData();
                formData.append("file", chunk);
                formData.append("fileName", file.name);
                formData.append("fileId", fileId);
                formData.append("chunkNumber", chunkNumber);
                formData.append("totalChunks", totalChunks);

                let response;

                try {
                    response = await fetch("upload.php", {
                        method: "POST",
                        body: formData
                    });
                } catch (error) {
                    alert("Upload connection failed.");
                    return false;
                }

                let result = await response.json();

                if (!result.success) {
                    alert(result.message);
                    return false;
                }

                let percent = Math.round(((chunkNumber + 1) / totalChunks) * 100);

                document.getElementById("progress-" + index).innerText = percent + "%";

                await sleep(1000);
            }

            return true;
        }

        function pauseUpload() {
            if (uploading) {
                paused = true;
            }
        }

        function resumeUpload() {
            paused = false;
        }
        </script>
    </body>
</html>