import { photoScreen, photoUploader, storyViewer } from './photo-uploader';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('photoUploader', photoUploader);
    window.Alpine.data('storyViewer', storyViewer);
    window.Alpine.data('photoScreen', photoScreen);
});
