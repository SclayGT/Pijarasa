# Model BISINDO opsional

Model terlatih belum disediakan. Aplikasi menggunakan mode penilaian mandiri dan tidak mengarang prediksi. Pendeteksian tangan MediaPipe hanya menunjukkan keberadaan tangan; bukan bukti ketepatan BISINDO.

Pasang model TensorFlow.js LayersModel terverifikasi sebagai `model.json`, seluruh berkas bobot yang dirujuk, dan `labels.json` berisi array label keluaran. Jangan menaruh model acak atau label tebakan. Dokumentasikan dataset, persetujuan, lisensi, bahasa/varian isyarat, dan hasil evaluasi penutur BISINDO.

Adapter awal menerima bentuk `[1,63]`: 21 landmark satu tangan (x,y,z), dikurangi titik pergelangan lalu dibagi nilai absolut terbesar. Model yang dilatih dengan kontrak berbeda wajib disertai penggantian adapter `public/assets/classifier.js`. BISINDO meliputi gestur dua tangan dan gerakan; adapter satu tangan ini belum memadai untuk seluruh kosakata. Jangan mengaktifkan penilaian kosakata dinamis dengan model huruf statis.

Hasil >=0,85 dengan label sesuai menawarkan konfirmasi, bukan otomatis mencatat. 0,65–0,85 hanya menampilkan petunjuk hampir sesuai. Ambang merupakan pengaturan awal yang perlu kalibrasi terhadap dataset validasi.
