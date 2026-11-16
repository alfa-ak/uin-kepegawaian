<?php
$token = "956151f06458f71738f3fb2a3979246edc4430a39d09a58b965ace48ca7a4f2e";
?>

<!DOCTYPE html>
<html>

<head>
    <title>Data Pegawai</title>
</head>

<body>

    <h2>Data Pegawai</h2>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>NIP</th>
                <th>Nama</th>
                <th>Jabatan</th>
                <th>Gaji Pokok</th>
            </tr>
        </thead>
        <tbody id="data-pegawai">
            <tr>
                <td colspan="5">Memuat data...</td>
            </tr>
        </tbody>
    </table>

    <script>
        const token = <?= json_encode($token) ?>;

        fetch("http://uin-kepegawaian.test/api/pegawai-auth-cors.php", {
                method: "GET",
                headers: {
                    "Authorization": "Bearer " + token,
                    "Content-Type": "application/json"
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error("HTTP Error: " + response.status);
                }
                return response.json();
            })
            .then(result => {

                const tbody = document.getElementById("data-pegawai");
                tbody.innerHTML = "";

                if (result.status && result.data) {

                    result.data.forEach(pegawai => {

                        const row = document.createElement("tr");

                        [
                            pegawai.id,
                            pegawai.nip,
                            pegawai.nama,
                            pegawai.jabatan,
                            pegawai.gaji_pokok
                        ].forEach(value => {
                            const td = document.createElement("td");
                            td.textContent = value ?? "";
                            row.appendChild(td);
                        });

                        tbody.appendChild(row);
                    });

                } else {
                    tbody.innerHTML =
                        '<tr><td colspan="5">Data tidak ditemukan</td></tr>';
                }
            })
            .catch(error => {
                console.error("Gagal mengambil data:", error);

                document.getElementById("data-pegawai").innerHTML =
                    '<tr><td colspan="5">Akses API gagal atau diblokir CORS</td></tr>';
            });
    </script>

</body>

</html>`