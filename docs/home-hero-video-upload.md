# Homepage hero video uploads

In Admin → Homepage → Hero Section, choose **Video URL** for a direct MP4/WebM URL, or **Upload video** for a local video (maximum 50 MB). YouTube page URLs are not direct video files. Save the form to apply the change. A successful replacement or switch to URL deletes the previous upload managed by this feature; removing a selection without saving does not delete it. Other existing files and external URLs are never deleted.

Uploads use the local `public` disk under `storage/app/public/hero-videos`. Ensure `public/storage` points to `storage/app/public` (normally `php artisan storage:link`), and the directory is writable. Back up videos along with public storage if needed. Video delivery uses the hosting server's bandwidth. Muted autoplay is subject to browser and device policies.

Livewire's temporary upload policy retains the 5 MB image limit and permits MP4/WebM up to 50 MB for authenticated administrators. The hero field separately validates the file. Temporary uploads are cleaned by Livewire's configured cleanup. Permanent files saved before an interrupted or failed settings save may remain and should be checked manually; never delete the currently configured file.

`public/.user.ini` allows the necessary PHP upload sizes on hosts that honor it. Other hosts may require PHP `upload_max_filesize` of at least 50M, `post_max_size` above 50M, sufficient input time, and corresponding web server/proxy request-body limits. Server configuration changes may need a reload or host support. Test an upload on the target host after deployment.
