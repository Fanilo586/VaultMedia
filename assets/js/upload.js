// assets/js/upload.js
let uploadedFile = null;

const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('file-input');
const uploadPreview = document.getElementById('upload-preview');
const uploadInner = dropZone.querySelector('.upload-inner');
const btnStep1 = document.getElementById('btn-step1');

const ICONS = { audio: '🎵', video: '🎬', image: '🖼' };

function formatBytes(b) {
  if (b < 1024) return b + ' B';
  if (b < 1048576) return (b/1024).toFixed(1) + ' KB';
  return (b/1048576).toFixed(1) + ' MB';
}

function getFileType(mime) {
  if (mime.startsWith('audio')) return 'audio';
  if (mime.startsWith('video')) return 'video';
  if (mime.startsWith('image')) return 'image';
  return 'file';
}

function showPreview(file) {
  uploadedFile = file;
  const type = getFileType(file.type);
  document.getElementById('file-type-icon').textContent = ICONS[type] || '📄';
  document.getElementById('file-name-display').textContent = file.name;
  document.getElementById('file-size-display').textContent = formatBytes(file.size);

  uploadInner.style.display = 'none';
  uploadPreview.style.display = 'flex';
  btnStep1.disabled = false;

  // Auto-set player type
  if (type === 'audio') selectPlayer('audio');
  else if (type === 'video') selectPlayer('video');
  else if (type === 'image') selectPlayer('image');
}

function clearFile() {
  uploadedFile = null;
  fileInput.value = '';
  uploadInner.style.display = 'flex';
  uploadPreview.style.display = 'none';
  btnStep1.disabled = true;
}

fileInput.addEventListener('change', e => {
  if (e.target.files[0]) showPreview(e.target.files[0]);
});

document.getElementById('btn-remove-file').addEventListener('click', clearFile);

// Drag and drop
dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
dropZone.addEventListener('drop', e => {
  e.preventDefault();
  dropZone.classList.remove('dragover');
  const file = e.dataTransfer.files[0];
  if (file) {
    fileInput.files = e.dataTransfer.files;
    showPreview(file);
  }
});

btnStep1.addEventListener('click', () => goToStep(2));
