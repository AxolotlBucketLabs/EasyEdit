# Roadmap EasyEdit cho Axolotl-PM

## Phạm vi

Mục tiêu là giữ các thao tác chỉnh sửa an toàn trên Axolotl-PM 5.53.0 và PHP 8.4, với PHPStan `max`. Mốc bắt đầu là `68570bc5`. Mã nguồn server dùng để kiểm tra là [`6f76778a`](https://github.com/axolotl-pm/PocketMine-MP/tree/6f76778a7bed75ca75046d2f0c185bef1ed59ae9), thuộc bản 5.53.0. `plugin.yml` khai báo API 5.53.0. Giao thức Bedrock đi theo server này.

[Bảng truy vết upstream](UPSTREAM-TRIAGE.md) bao gồm 144 issue và PR trong ảnh chụp ngày 27/12/2026. Bảng fork bên dưới dựa trên 11 fork được audit ngày 28/12/2026, 30 nhánh và 1.493 commit có thể truy cập. Lịch sử chung được kiểm kê bằng Git, phần đọc thay đổi tập trung vào 60 commit có khác biệt. Trạng thái đóng hoặc merge không chứng minh hành vi đúng trên Axolotl-PM.

Mỗi thay đổi độc lập được commit trên `main` local. Các thay đổi từ fork được chuyển theo hợp đồng API hiện tại, có kiểm thử tương ứng khi khả thi. Những đề xuất chưa đủ dữ liệu hoặc đòi hỏi thay đổi định dạng lưu trữ được ghi ở các mốc sau.

## M1 — Vòng đời và lỗi tác vụ

- [x] `e47cf7f3` xử lý hủy khi đang chờ block state lúc shutdown. Đã thử bản vá trên server riêng 3 lần sau khi tái hiện treo 3 lần ở baseline.
- [x] `f2a022fe` chỉ gửi thông báo thành công khi tác vụ thành công. Vẫn giữ dữ liệu undo của tác vụ dở dang. Kiểm thử callback trực tiếp và qua payload cho cả thành công, lỗi, hủy.
- [x] `4087274b` tách serializer khỏi đăng ký runtime ID trong worker. Test mô phỏng ID đã được dùng; cần thử thêm cùng plugin khối tùy chỉnh trên server thật.
- [ ] Chạy kiểm thử tích hợp khi dừng giữa một tác vụ chỉnh sửa đang chạy và khi người chơi ngắt kết nối. Kiểm tra history sau hủy một phần.

## M2 — Dữ liệu thế giới và lịch sử

- [x] `c53c4bfd` dùng `World::setChunk()` cho đường trả về chunk đầy đủ, giữ đường cập nhật subchunk cho chỉnh sửa nhỏ. Probe trên server riêng xác nhận block còn sau save, unload và reload.
- [x] `cba99a6e` gửi lại khối ảo của cửa sổ và đường viền khi client nhận chunk. Cần xác minh hình ảnh trên client Bedrock.
- [ ] #118, #122 và các báo cáo undo cũ cần kiểm thử block, tile, entity và collision qua nhiều chunk, tọa độ âm, undo/redo và save/reload. Dùng bản sao world riêng. Chưa tái hiện được mất dữ liệu của #118.
- [ ] #116 và nhóm rotate/flip cần kiểm tra đủ ba trục, selection lớn, offset âm, block có hướng và NBT. So sánh từng block với dữ liệu trước biến đổi.
- [ ] Kiểm tra giới hạn `history-depth`, thao tác copy/cut/paste và cleanup khi world bị unload. Xác nhận lỗi hiển thị và lỗi lưu riêng biệt.

## M3 — Tương thích và kiểm tra tự động

- [x] `719f69c3` thêm CI PHP 8.4, PHPStan `max` và các test hồi quy với checkout Axolotl-PM ghim theo commit. Workflow đã được kiểm tra bằng các lệnh tương ứng ở local. Chưa chạy trên GitHub Actions.
- [x] `842fa356` dùng phiên bản block state từ metadata bundled khi offline và báo rõ file dữ liệu thiếu. Test bắt được phiên bản 0 trước sửa.
- [ ] Kiểm tra build PHAR và folder với submodule sạch, đường download lỗi và dữ liệu phiên bản không khớp. Ghi phiên bản server, client và dữ liệu trong kết quả.
- [ ] Kiểm tra các lệnh, quyền, bản dịch, packet và hành vi client bằng Golem hoặc client Bedrock. Với #126 và #130 cần môi trường proxy/anti-cheat tương ứng.

## M4 — Lệnh, pattern và trải nghiệm

- [x] `b018f0ea` loại điểm 0 trong phép chọn ngẫu nhiên để pattern 0% không được chọn. Có test hồi quy.
- [x] `//iteminfo`, brush hình học, tên trục và gợi ý lệnh đã có trên main. Đối chiếu #30, #115, #128 và các thay đổi giao thức liên quan.
- [ ] #71 và #123 đã có cách lọc qua checkblock. Xác định cú pháp cho brush expand/smooth theo mặt trước khi thêm.
- [ ] #83 cần bộ lọc lúc copy. Kiểm tra ảnh hưởng đến clipboard và undo. #20 cần tùy chọn hiển thị thông tin khi chọn và đo chi phí đếm.

## M5 — Vùng chọn và hiệu năng

- [ ] Đánh giá multi-region, polygon/convex và lệnh chọn chunk từ Iridia. Thiết kế hợp đồng selection, serialization, clipboard, undo và đường viền trước khi port từng kiểu.
- [ ] Benchmark thay đổi vòng lặp/lookup của Iridia trên cùng world và cùng thao tác. So sánh thời gian, RAM, block và tile sau chỉnh sửa. Chỉ nhận tối ưu khi kết quả đúng và có lợi ích đo được.

## M6 — Tính năng cần thiết kế

- [ ] #84, #119, #141 đề xuất đổi biome. Thiết kế lưu biome theo trục Y, undo/redo, đồng bộ client và save/reload. Chưa triển khai vì history hiện tập trung vào block.
- [ ] #24 và #93 đề xuất `//fix`. Xác định loại block cần sửa, quy tắc mapping và cách xem trước trước khi thay đổi world.
- [ ] #101 đề xuất API cho plugin khác. Xác định quyền truy cập world, vòng đời tác vụ, hủy và tính ổn định của API.

## M7 — Báo cáo và tích hợp cần thêm bằng chứng

- [ ] Thu thập log và phiên bản cho các báo cáo thiếu thông tin, gồm #126, #130, #133. Tái hiện trên môi trường tương ứng trước khi sửa.
- [ ] Với lỗi chỉ có ảnh, log cũ hoặc liên quan fork server khác, lưu bằng chứng còn thiếu và điều kiện tái hiện. Không đánh dấu đã sửa khi chưa xác minh.
- [ ] Nếu cần báo cáo chẩn đoán, thiết kế bản xuất cục bộ theo yêu cầu, lọc dữ liệu người chơi và cho người vận hành tự xem trước. EasyEdit hiện không có chức năng tự tải crash report lên dịch vụ riêng. Không gửi issue hay dữ liệu ra ngoài trong quá trình này.

## Đối chiếu các fork

| Nguồn | Quyết định |
|---|---|
| [axolotl-plugin-orphanage/EasyEdit](https://github.com/axolotl-plugin-orphanage/EasyEdit) | Ưu tiên cao nhất. `63dc5bd` port 5.45, Composer, PHPStan và CI. Main đã dùng 5.53 và PHPStan `max`; CI mới ghim source server. `9e3b1fa` sửa shutdown, `9c910a0` sửa cảnh báo PHPStan, `075ede1` merge cùng bản sửa qua [PR #1](https://github.com/axolotl-plugin-orphanage/EasyEdit/pull/1). Đã chuyển cả hành vi và sửa phân tích tĩnh trong `e47cf7f3`. |
| [xEditedNewt/EasyEdit](https://github.com/xEditedNewt/EasyEdit) | `c4fd43f` và `e58009a` đã chuyển trong `f2a022fe`, `4087274b`. Packet và fallback đã có triển khai tương đương. |
| [Iridia-Bedrock/FastAsyncWorldEdit](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit) | `8c5fd64` được chuyển chọn lọc trong `c53c4bfd`, `cba99a6e`. [PR #1](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/1), [#2](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/2), [#3](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/3) thuộc M5. [#4](https://github.com/Iridia-Bedrock/FastAsyncWorldEdit/pull/4) cần benchmark. Giữ tên và bản dịch EasyEdit. |
| [Pikotyan484/EasyEdit](https://github.com/Pikotyan484/EasyEdit) | [PR #1](https://github.com/Pikotyan484/EasyEdit/pull/1), [#2](https://github.com/Pikotyan484/EasyEdit/pull/2), [#3](https://github.com/Pikotyan484/EasyEdit/pull/3) sửa API packet và thêm Composer. Main đã dùng API hiện tại, giữ công cụ kiểm tra riêng. |
| [DerCooleVonDem/EasyEdit](https://github.com/DerCooleVonDem/EasyEdit) | Brush hình học đã có trên main và upstream [#128](https://github.com/platz1de/EasyEdit/pull/128). |
| [NhanAZ-Contributions/EasyEdit](https://github.com/NhanAZ-Contributions/EasyEdit) | Tên trục và tiếng Việt đã được tích hợp. |
| [SkyLake-git/EasyEdit](https://github.com/SkyLake-git/EasyEdit) | PHP 8.4, tên trục và cập nhật Bedrock đã được đối chiếu với main. |
| [matsuyuki1231/EasyEdit](https://github.com/matsuyuki1231/EasyEdit) | Thay `PacketSerializerContext` và gợi ý lệnh cũ đã có hướng tương đương trên main. |
| [altayofficial/EasyEdit](https://github.com/altayofficial/EasyEdit) | Hỗ trợ Altay riêng, chưa có yêu cầu hỗ trợ nền tảng này. |
| [PIXRA-Network/EasyEdit-NG](https://github.com/PIXRA-Network/EasyEdit-NG) | Shim NetherGames không áp dụng cho API Axolotl-PM. |
| [Silentmussle913/EasyEdit-SRBWFork](https://github.com/Silentmussle913/EasyEdit-SRBWFork) | API packet cũ và ID cố định đã được thay bằng API hiện tại và xử lý worker ở M1. |

## Nghiệm thu

Đặt `AXOLOTL_PM_DIR` trỏ tới checkout server 5.53.0 có `vendor/` được cài bằng Composer. Chạy PHPStan bằng `php "$AXOLOTL_PM_DIR/vendor/bin/phpstan.phar" analyse -c phpstan.neon` và các test trong `tests/*.php`. Workflow `quality.yml` chạy cùng các test trên PHP 8.4. `tests/fixtures/ChunkPersistenceProbe` chỉ được chạy trên server và world dùng riêng cho kiểm thử vì nó sửa block và dừng server.

Đã kiểm tra trên PHP 8.4.28 và Axolotl-PM 5.53.0. PHPStan `max` không báo lỗi, 329 tệp PHP qua kiểm tra cú pháp và 7 test CLI qua. DevTools 4.3.0 kiểm tra cấu trúc và build PHAR thành công. Các tệp nguồn và metadata được đối chiếu với PHAR. Golem chạy set, undo, redo, gợi ý lệnh và iteminfo trên PHAR với `download-data: false`. Server thoát mã 0. Probe riêng xác nhận lưu và tải lại chunk.

Các test hiện có xác nhận từng phần của luồng. Các mục chưa đánh dấu vẫn cần kiểm thử hoặc thiết kế như ghi ở từng mốc. Kết quả hiển thị trên client, plugin bên thứ ba và toàn bộ lịch sử undo chưa được xác nhận đầy đủ.
