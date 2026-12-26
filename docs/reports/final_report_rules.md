# ĐẶC TẢ TIÊU CHUẨN ĐỊNH DẠNG (FORMAT) LUẬN VĂN THẠC SĨ

**Căn cứ:** Quyết định số 1799/QĐ-ĐHCT ngày 18/6/2021 của Trường Đại học Cần Thơ.

**Phạm vi tài liệu:** Chỉ chứa các thông số kỹ thuật về định dạng trang, phông chữ, giãn dòng, đánh số, bảng biểu, hình vẽ, công thức, trích dẫn và slide báo cáo. Dùng làm bộ quy tắc cấu hình (`Format Config / Linter Rules`) cho các công cụ soạn thảo hoặc AI Agent xử lý định dạng văn bản.

---

## 1. THIẾT LẬP TRANG IN VÀ KHỔ GIẤY (PAGE SETUP)

* **Khổ giấy:** A4 ($210 \times 297\text{ mm}$), giấy trắng, mực in đen (trừ hình/biểu đồ màu).
* **Hướng giấy (`Orientation`):** Đứng (`Portrait`). Ngoại lệ: Bảng hoặc hình quá rộng có thể xoay ngang (`Landscape`).
* **Định lề (`Margins`):**
  * Lề trái (`Left`): `3,0 cm`
  * Lề phải (`Right`): `2,0 cm`
  * Lề trên (`Top`): `2,0 cm`
  * Lề dưới (`Bottom`): `2,0 cm`
  * Đầu trang (`Header`): `1,0 cm`
  * Chân trang (`Footer`): `1,0 cm`

---

## 2. PHÔNG CHỮ, CỠ CHỮ VÀ MẬT ĐỘ KÝ TỰ (TYPOGRAPHY)

* **Phông chữ (`Font family`):** `Times New Roman`, bảng mã Unicode (TCVN 6909:2001).
* **Mật độ chữ (`Character spacing`):** Bình thường (`Normal`), không nén (`Condensed`) hoặc kéo giãn (`Expanded`) khoảng cách giữa các ký tự.
* **Bảng quy định Cỡ chữ (`Font size`) & Kiểu chữ (`Font style`):**

| Thành phần văn bản | Cỡ chữ | Kiểu chữ | Căn lề (`Alignment`) | Ghi chú định dạng |
| :--- | :---: | :--- | :--- | :--- |
| **Tiêu đề Chương & Tên Chương** | `14 pt` | IN HOA, **In đậm** | Canh giữa (`Center`) | Bắt đầu ở đầu trang mới |
| **Tiểu mục cấp 1, 2, 3 & phụ (`a, b, c`)** | `13 pt` | Chữ thường, **In đậm** | Canh đều/trái | Thụt đầu dòng `1,0 cm` |
| **Nội dung văn bản chính** | `13 pt` | Chữ đứng thường | Canh đều (`Justify`) | Thụt đầu dòng `1,0 cm` |
| **Tên Bảng biểu** | `12 pt` *(hoặc `11 pt`)* | Chữ đứng thường (**Không** đậm, **không** nghiêng) | Canh trái (`Left`) | Đặt **phía trên** bảng |
| **Tên Hình vẽ / Đồ thị** | `12 pt` *(hoặc `11 pt`)* | Chữ đứng thường (**Không** đậm, **không** nghiêng) | Canh giữa (`Center`) | Đặt **phía dưới** hình |
| **Nội dung trong Bảng / Hình** | `11–12 pt` | Chữ đứng thường | Chữ canh trái, Số canh phải | Tùy chỉnh vừa khung bảng |
| **Công thức / Phương trình** | `12 pt` | Theo chuẩn toán học | Canh giữa, số hiệu canh phải | Số hiệu đặt trong ngoặc `(X.Y)` |
| **Phụ chú cuối trang (`Footnotes`)** | `10 pt` | Chữ đứng thường | Canh đều/trái | Đặt ở chân trang |
| **Ghi chú dưới Bảng / Hình** | `10 pt` | Chữ đứng thường | Canh trái | Đặt ngay dưới bảng/hình |
| **Số trang (`Page numbers`)** | `13 pt` | Chữ đứng thường | Canh giữa (`Center`) | Đặt ở `Footer` |

---

## 3. GIÃN DÒNG, KHOẢNG CÁCH ĐOẠN VÀ THỤT ĐẦU DÒNG (PARAGRAPH & SPACING)

* **Thụt đầu dòng (`First line indent` / `Tab`):** `1,0 cm` áp dụng thống nhất cho mọi đoạn văn bản và mọi cấp tiểu mục.
* **Giãn dòng (`Line spacing`):**
  * **Mặc định (`1,2 lines`):** Áp dụng cho toàn bộ văn bản nội dung chính.
  * **Ngoại lệ (`1,0 line` - Single):** Áp dụng cho:
    1. Danh mục Tài liệu tham khảo.
    2. Nội dung bên trong Bảng biểu và Hình vẽ.
    3. Phần ghi chú dưới Bảng.
    4. Toàn bộ phần Phụ lục.
* **Khoảng cách đoạn (`Paragraph spacing`):**
  * Đoạn văn thông thường: `Before: 0 pt`, `After: 0 pt` (hoặc đồng nhất không tạo khoảng trống thừa giữa các đoạn).
  * Tiêu đề tiểu mục so với đoạn văn phía trên: `Before: 6 pt`, `After: 0 pt`.
  * Danh sách liệt kê nhiều dòng liên tục: `Before: 0 pt`, `After: 0 pt`, giãn dòng `1,2 lines`.
* **Quy tắc ngắt trang (`Pagination control`):** Cài đặt thuộc tính `Keep with next` cho tất cả tiêu đề chương và tiểu mục. Không bao giờ để tiêu đề nằm ở dòng cuối cùng của trang mà nội dung lại nhảy sang trang sau.

---

## 4. ĐỊNH DẠNG TRANG BÌA VÀ GÁY SÁCH (COVER & SPINE)

* **Quy tắc chung cho Trang bìa chính & Bìa phụ:**
  * Toàn bộ chữ viết **IN HOA**, canh giữa (`Center`).
  * **Không** chèn logo trường, **không** in màu, **không** đóng khung viền.
  * Khi ngắt dòng tên đề tài, phải ngắt theo cụm từ có nghĩa.
* **Thông số chi tiết Trang bìa chính (Đóng bìa cứng màu xanh dương, in chữ nhũ vàng):**
  * `BỘ GIÁO DỤC VÀ ĐÀO TẠO` — `14 pt`, **In đậm**
  * `TRƯỜNG ĐẠI HỌC CẦN THƠ` — `14 pt`, **In đậm**
  * `HỌ VÀ TÊN HỌC VIÊN` — `14 pt`, **In đậm**
  * `TÊN ĐỀ TÀI LUẬN VĂN` — `18 pt` hoặc `20 pt`, **In đậm**
  * `LUẬN VĂN THẠC SĨ` — `14 pt`, **In đậm**
  * `NGÀNH: ...` / `MÃ SỐ: ...` — `14 pt`, **In đậm**
  * `NĂM ...` — `14 pt`, **In đậm**
* **Thông số bổ sung trên Trang bìa phụ (In trên giấy trắng thường):**
  * Bổ sung dòng `MÃ SỐ HV: ...` dưới họ tên học viên (`14 pt`, **In đậm**).
  * Bổ sung `NGƯỜI HƯỚNG DẪN` và `HỌC HÀM, HỌC VỊ, HỌ TÊN` phía trên dòng Năm (`13–14 pt`, **In đậm**).
* **Gáy luận văn (`Spine`):** Chữ IN HOA, **In đậm**, cỡ `14 pt`, định dạng: `HỌ TÊN HỌC VIÊN – LUẬN VĂN THẠC SĨ – NĂM THỰC HIỆN`.

---

## 5. QUY TẮC ĐÁNH SỐ TRANG VÀ PHÂN CẤP TIÊU ĐỀ

### 5.1. Đánh số trang (`Page Numbering`)

* **Vị trí:** Canh giữa ở chân trang (`Footer`), phông `Times New Roman`, cỡ `13 pt`, kiểu đứng thường.
* **Chia Section đánh số:**
  1. **Section 1 (Trang bìa chính, Trang bìa phụ):** Không đánh số trang (`Suppress page number`).
  2. **Section 2 (Trang xác nhận Hội đồng $\rightarrow$ Danh mục từ viết tắt):** Đánh số **La Mã chữ thường** (`i, ii, iii, iv, v...`).
  3. **Section 3 (Từ trang đầu Chương 1 $\rightarrow$ Hết Tài liệu tham khảo):** Đánh số **chữ số Ả Rập** (`1, 2, 3...`), bắt đầu lại từ `1`.
  4. **Section 4 (Phần Phụ lục):** Đánh số **chữ số Ả Rập** lại từ đầu (`1, 2, 3...`) hoặc theo quy ước riêng.

### 5.2. Đánh số Chương và Tiểu mục (`Heading Numbering`)

* **Cấu trúc phân cấp:** Tối đa **3 cấp tiểu mục** (tối đa 4 chữ số):
  * Chương: `CHƯƠNG 1` (dòng 1) / `TÊN CHƯƠNG` (dòng 2) — Cỡ `14 pt`, IN HOA, **In đậm**, canh giữa.
  * Tiểu mục cấp 1 (2 chữ số): `1.1 Tên tiểu mục` — Cỡ `13 pt`, **In đậm**, thụt đầu dòng `1,0 cm`.
  * Tiểu mục cấp 2 (3 chữ số): `1.1.1 Tên tiểu mục` — Cỡ `13 pt`, **In đậm**, thụt đầu dòng `1,0 cm`.
  * Tiểu mục cấp 3 (4 chữ số): `1.1.1.1 Tên tiểu mục` — Cỡ `13 pt`, **In đậm**, thụt đầu dòng `1,0 cm`.
  * Tiểu mục phụ dưới cấp 3: `a) Tên tiểu mục phụ` — Cỡ `13 pt`, **In đậm**, thụt đầu dòng `1,0 cm`.
* **Quy tắc cú pháp tiêu đề:**
  * **Không** đặt dấu chấm (`.`) hoặc dấu hai chấm (`:`) ở cuối tên chương và tên các tiểu mục.
  * Nếu chia tiểu mục con ở một cấp, phải có **tối thiểu 2 tiểu mục** cùng cấp đó (ví dụ: có `2.1.1` thì bắt buộc phải có `2.1.2`).
* **Quy tắc hiển thị trong Trang Mục lục:** Chỉ xuất hiện đến **tiểu mục cấp 2 (nhóm 3 chữ số, ví dụ: `2.1.1`)**. Không hiển thị cấp 3 (`2.1.1.1`) và không liệt kê chi tiết bên trong Phụ lục.

---

## 6. ĐỊNH DẠNG BẢNG BIỂU, HÌNH VẼ VÀ CÔNG THỨC

### 6.1. Bảng biểu (`Tables`)

* **Đánh số:** `Bảng [Số chương].[Số thứ tự]` (Ví dụ: `Bảng 2.1`). Khi nhắc trong văn bản, chữ `"Bảng"` viết hoa.
* **Tiêu đề bảng:** Đặt **phía trên** bảng, canh lề trái (`Left`), cỡ `12 pt`, đứng thường (**không** đậm, **không** nghiêng).
* **Đường viền (`Borders`):**
  * **Không** kẻ đường dọc (`Vertical borders = None`).
  * **Không** kẻ đường ngang giữa các hàng dữ liệu (`Inside horizontal borders = None`).
  * **Chỉ kẻ 3 đường ngang** độ dày `1 pt`: (1) Trên cùng của bảng, (2) Ngay dưới hàng tiêu đề cột, và (3) Dưới cùng kết thúc bảng.
* **Căn lề trong ô (`Cell alignment`):**
  * Cột đầu tiên và các cột chứa văn bản (Text): Canh trái (`Left`).
  * Các cột chứa số liệu (và tiêu đề của cột số liệu đó): Canh phải (`Right`).
* **Định dạng số trong bảng:**
  * Viết liền không khoảng trắng giữa số trung bình, dấu `$\pm$` và độ lệch chuẩn (Ví dụ: `$0,18\pm0,02^a$`).
  * Ký hiệu phân nhóm thống kê (`a, b, c`) định dạng chỉ số trên (`Superscript`).
* **Vị trí:** Đặt ngay sau đoạn văn bản đề cập đến nó; **không** đặt ngay sau tiêu đề mục/tiểu mục.

### 6.2. Hình vẽ / Biểu đồ / Sơ đồ (`Figures`)

* **Đánh số:** `Hình [Số chương].[Số thứ tự]` (Ví dụ: `Hình 3.1`; hình ghép nhiều phần đánh `Hình 3.1a`, `Hình 3.1b`). Khi nhắc trong văn bản, chữ `"Hình"` viết hoa.
* **Tiêu đề hình:** Đặt **phía dưới** hình, canh giữa (`Center`), cỡ `12 pt`, đứng thường (**không** đậm, **không** nghiêng).
* **Định dạng hình ảnh:**
  * Căn giữa (`Center`), chế độ bao chữ là `In line with text`.
  * **Không** đóng khung viền xung quanh hình (`Border = None`).
  * **Không** đặt tiêu đề lặp lại ở phía trên bên trong đồ thị/ảnh.
  * Độ dày nét vẽ biểu đồ: `1,5 – 2 pt`. Phông chữ bên trong hình dùng `Times New Roman`.
  * Đồ thị bắt buộc có nhãn tên và đơn vị ở cả trục $x$ và trục $y$.

### 6.3. Công thức toán học (`Equations`)

* **Định dạng:** Soạn bằng công cụ `Equation` (hoặc chèn ảnh độ phân giải $\ge 300\text{ dpi}$), cỡ chữ `12 pt`.
* **Đánh số:** Đánh số thứ tự theo chương đặt trong ngoặc đơn `(X.Y)` (Ví dụ: `(2.1)`), canh lề phải (`Right`). Nhóm phương trình có thể đánh `(5.1.1)`, `(5.1.2)`.

---

## 7. ĐỊNH DẠNG CHÍNH TẢ SỐ, ĐƠN VỊ VÀ DẤU CÂU (SYNTAX RULES)

* **Dấu câu:** Dấu `.` `,` `:` `;` `?` `!` viết **liền ngay sau ký tự cuối cùng** của từ đứng trước và **cách 1 khoảng trắng** với từ đứng sau.
* **Dấu ngoặc `(` `)`:** Viết **liền** với ký tự đầu tiên và ký tự cuối cùng bên trong ngoặc. Đúng: `(hệ thống)`; Sai: `( hệ thống )`.
* **Định dạng số:**
  * Dấu phân cách thập phân: **Dấu phẩy (`,`)** — Ví dụ: `3,25`.
  * Dấu phân cách hàng ngàn: **Dấu chấm (`.`)** — Ví dụ: `1.230`.
* **Đơn vị đo lường (Hệ SI):**
  * Viết cách chữ số **1 khoảng trắng**: `10 kg`, `5 L` (chữ L viết hoa), `2,5 ha`, `45 ppt`.
  * **Ngoại lệ viết liền (0 khoảng trắng):** Phần trăm (`50%`) và độ C (`$28^{\circ}\text{C}$`).

---

## 8. ĐỊNH DẠNG TRÍCH DẪN VÀ DANH MỤC TÀI LIỆU THAM KHẢO

* **Giãn dòng danh mục:** `1,0 line` (Single).
* **Thụt lề đoạn (`Indentation`):** Chế độ `Hanging indent` (từ dòng thứ 2 trở đi thụt vào thẳng hàng với dòng đầu tiên).
* **Chọn 1 trong 2 chuẩn duy nhất cho toàn văn bản:**

### 8.1. Chuẩn IEEE

* **Trong văn bản:** Số thứ tự trong ngoặc vuông `[1]`, đặt **trước** dấu chấm câu. Nhiều nguồn rời rạc: `[2, 10]`; liên tục: `[2-5]`; kèm trang: `[4, tr. 97]`.
* **Tên tác giả trong danh mục:**
  * Nước ngoài: `V. I. Lenin` (Viết tắt tên, tên đệm + Họ đầy đủ).
  * Việt Nam: `N. B. Châu` (Viết tắt họ, tên đệm + Tên đầy đủ).
  * 2 tác giả nối bằng `và` / `and`; 3–5 tác giả liệt kê hết; $\ge 6$ tác giả ghi 3 tác giả đầu + `...` + tác giả cuối (hoặc `et al.`).
* **Cấu trúc chuỗi định dạng:**
  * *Sách:* `[STT] Tác giả, Tên sách in nghiêng, lần XB. Nơi XB: Nhà XB, Năm.`
  * *Bài báo:* `[STT] Tác giả, “Tên bài báo,” Tên tạp chí in nghiêng, tập, số, trang, năm. DOI: xxx.`
  * *Hội nghị:* `[STT] Tác giả, “Tên bài viết,” trong Tên kỷ yếu, nơi tổ chức, thời gian in nghiêng, Nơi XB: Nhà XB, năm, trang.`
  * *Luận văn/án:* `[STT] Tác giả, “Tên đề tài in nghiêng,” Luận văn thạc sĩ/Luận án tiến sĩ, Cơ sở đào tạo, Địa điểm, năm.`
  * *Internet:* `[STT] Tác giả, “Tên tài liệu,” Thời gian. [Trực tuyến]. Địa chỉ: URL [Truy cập dd/mm/yyyy].`

### 8.2. Chuẩn APA

* **Trong văn bản:** `(Tác giả, Năm)`. Tác giả nước ngoài dùng **Họ** `(Biglan, 2019)`; tác giả Việt Nam dùng **Tên** `(Hùng, 2020)`. 2 tác giả dùng `&` `(Bảo & Nhân, 2019)`; $\ge 3$ tác giả dùng `và ctv.` / `et al.` `(Liên và ctv., 1999)`. Nhiều nguồn xếp theo năm `(Smith, 1959; Green, 1990)`.
* **Tên tác giả & Sắp xếp:**
  * Nước ngoài: `Lenin, V. I.` | Việt Nam: `Châu, N. H.`
  * Sắp xếp theo thứ tự **Alphabet** của từ đầu tiên đứng đầu dòng (Tên đối với người Việt, Họ đối với người nước ngoài).
* **Cấu trúc chuỗi định dạng:**
  * *Sách:* `Tác giả. (Năm). Tên sách in nghiêng. Nơi XB: Nhà XB.`
  * *Bài báo:* `Tác giả. (Năm). Tên bài báo. Tên tạp chí, tập in nghiêng(số), trang. DOI: xxx`
  * *Hội nghị:* `Tác giả. (Năm). Tên bài viết. Tên kỷ yếu, nơi tổ chức, năm in nghiêng (tr. trang). Nơi XB: Nhà XB.`
  * *Luận văn/án:* `Tác giả. (Năm). Tên đề tài in nghiêng (Luận văn thạc sĩ/Luận án tiến sĩ, Cơ sở đào tạo, Địa điểm).`
  * *Internet:* `Tác giả. (Năm). Tên tài liệu in nghiêng. Truy cập dd/mm/yyyy, từ URL`

---

## 9. TIÊU CHUẨN ĐỊNH DẠNG FILE TRÌNH CHIẾU (POWERPOINT SLIDES)

* **Thời lượng & Số lượng:** Khoảng `20 phút` (tỷ lệ `1 phút / 1 slide` $\approx 18 - 20\text{ slides}$).
* **Phông chữ:** Bắt buộc dùng phông **không chân (Sans-serif)** như `Arial`, `Calibri`, `Tahoma`, `Segoe UI` (Cấm dùng phông có chân như `Times New Roman`).
* **Cỡ chữ tối thiểu:**
  * Tiêu đề slide / Tên đề tài: Tối thiểu `32 pt` (Khuyên dùng `36 – 40 pt`).
  * Nội dung văn bản trên slide: Tối thiểu **`24 pt`**.
* **Mật độ văn bản (Quy tắc 8x8):**
  * Tối đa `8 – 10 dòng` / slide.
  * Tối đa `8 – 10 từ` / dòng.
  * Trình bày dạng gạch đầu dòng (`Bullet points`), cụm từ khóa ngắn gọn; ý phụ thụt lề vào trong và cỡ chữ nhỏ hơn ý chính (nhưng vẫn $\ge 24\text{ pt}$).
* **Đồ họa & Hiệu ứng:**
  * Hạn chế màu sắc sặc sỡ và tránh chữ màu nhạt.
  * Hạn chế tối đa hiệu ứng chuyển động (`Animations`).