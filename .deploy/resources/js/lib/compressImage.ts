/**
 * Mengecilkan foto di browser sebelum diunggah (hemat kuota di lapangan).
 * Hasil: JPEG, sisi terpanjang maksimal `maxSize` piksel.
 * Jika gagal (mis. format tidak didukung browser), file asli dikembalikan
 * dan server yang memutuskan menerima atau menolaknya.
 */
export async function compressImage(file: File, maxSize = 1600, quality = 0.8): Promise<File> {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
        const width = Math.round(bitmap.width * scale);
        const height = Math.round(bitmap.height * scale);

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return file;
        }

        // latar putih agar PNG transparan tidak menjadi hitam di JPEG
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (!blob) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

        return new File([blob], name, { type: 'image/jpeg' });
    } catch {
        return file;
    }
}
