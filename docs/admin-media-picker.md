# Admin media picker

Choose from Library shows existing non-deleted Media Library records plus images
found under `storage/app/public` and `public/assets`, with all folders selected
by default. Search and the optional folder filter apply to the combined list.
Scanning is read-only and runs when the picker is rendered; very large media
folders can make the picker slower. Image extensions supported by the catalog are
jpg, jpeg, jfif, png, apng, gif, webp, avif, svg, bmp and ico. Hidden directories/files, temporary
uploads and symbolic links are excluded. The public storage link must be configured
for `/storage/...` images to be accessible in a browser.

Existing public files that do not yet have a library record are registered only
when an administrator explicitly selects one. The record stores a reference URL,
not ownership of the file: library force-delete does not delete that existing
file. Browsing, searching and filtering do not create records or modify files.
Soft-deleted registered items remain hidden until restored. Existing external
assets remain selectable, although their availability depends on the external
server. Unavailable local files are identified and cannot be selected.

The scanner reads server files, not a remote object store. If the installation has
multiple web servers, ensure their public files and database are shared. Do not
place private files in either public directory. On production, verify both a new
upload and existing storage/assets selections, and test the public image URLs.
