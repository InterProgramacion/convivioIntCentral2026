import { photoScreen, photoUploader } from './photo-uploader';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('photoUploader', photoUploader);
    window.Alpine.data('photoScreen', photoScreen);
});
