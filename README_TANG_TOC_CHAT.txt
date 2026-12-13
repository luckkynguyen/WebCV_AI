TANG TOC CHATBOT WEB CV AI

Da dieu chinh trong ban nay:
- Dung gemini-3.8-flash lam model chinh va gemini-3.5-flash-lite lam model du phong khi gap loi may chu tam thoi, phu hop chat hoi dap ngan va giu do tre thap.
- Khong ep thinkingLevel trong generationConfig de tranh loi khong tuong thich giua cac model Gemini.
- Chi thu mot model du phong khi model chinh gap loi may chu tam thoi.
- Moi lan goi API co timeout 25 giay, tranh de mot luot chat treo qua lau.
- Gioi han lich su hoi thoai o backend van giu toi da 10 tin nhan gan nhat.

Luu y:
- Toc do thuc te con phu thuoc mang, tai may chu Google va quota cua API key.
- Khi tao CV cuoi cung, AI van phai tao JSON dai hon nen co the mat nhieu thoi gian hon mot cau hoi thong thuong.
- Neu model chinh tra ve 429 (het quota/gioi han), he thong khong co cach hop le de vuot quota; can cho quota reset hoac dung API key/model co quota kha dung.
- Kiem tra API key trong includes/config.php truoc khi chay.
