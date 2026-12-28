# Đối chiếu issue và PR upstream

Ảnh chụp audit ngày 27/12/2026. Mỗi mục có một dòng. Mã mốc liên kết với [roadmap](ROADMAP.md).

Trạng thái GitHub phản ánh thảo luận tại thời điểm audit. Quyết định là hướng xử lý trên main local. Các mục lịch sử chưa có phép thử riêng vẫn cần xác minh khi chạy thực tế.

| Mục | Trạng thái | Nội dung | Mốc và hướng xử lý |
|---|---|---|---|
| [#1](https://github.com/platz1de/EasyEdit/issues/1) | Đóng | Paste lỗi kiểu đối số getChunk trên API cũ. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#2](https://github.com/platz1de/EasyEdit/issues/2) | Đóng | Undo làm các lệnh tiếp theo không chạy, log lỗi ItemFactory. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#3](https://github.com/platz1de/EasyEdit/issues/3) | Đóng | Undo báo thành công nhưng thế giới không đổi, kể cả bản dev lúc đó. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#5](https://github.com/platz1de/EasyEdit/issues/5) | Đóng | Đề nghị hset, cube và hcube. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#6](https://github.com/platz1de/EasyEdit/issues/6) | Đóng | Đề nghị trọng số phần trăm và xoay công trình. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#7](https://github.com/platz1de/EasyEdit/issues/7) | Đóng | Hỏi hỗ trợ ExtendedBlocks trên API 3, maintainer dừng cập nhật API này. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#8](https://github.com/platz1de/EasyEdit/issues/8) | Đóng | World bị unload khi dùng AutoDisableWorlds, báo lỗi Position. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#9](https://github.com/platz1de/EasyEdit/pull/9) | Merge | PR kiểm tra dữ liệu trước khi EditThread chờ. | M1 · Thay đổi vòng chờ cũ đã được xem xét; sửa shutdown trong e47cf7f3. |
| [#10](https://github.com/platz1de/EasyEdit/issues/10) | Đóng | Yêu cầu không rõ về lệnh dọn đối tượng. | M7 · Thiếu phạm vi rõ hoặc ngoài mục tiêu hiện tại. |
| [#11](https://github.com/platz1de/EasyEdit/issues/11) | Đóng | Tile/chest mất dữ liệu không ổn định khi set trong chunk. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#12](https://github.com/platz1de/EasyEdit/issues/12) | Đóng | Đề nghị tách bản dịch ra từng tệp. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#13](https://github.com/platz1de/EasyEdit/issues/13) | Đóng | Đề nghị builder wand mở rộng mặt khối liên thông. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#16](https://github.com/platz1de/EasyEdit/pull/16) | Merge | PR thêm bản dịch Nhật. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#17](https://github.com/platz1de/EasyEdit/issues/17) | Đóng | Import Sponge schematic thiếu palette hoặc chứa block chưa biết. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#18](https://github.com/platz1de/EasyEdit/issues/18) | Đóng | PM4 lỗi nạp dữ liệu chuyển đổi và logException, maintainer chỉ sang dev. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#19](https://github.com/platz1de/EasyEdit/issues/19) | Đóng | Lỗi hiển thị có thể không thuộc EasyEdit. | M7 · Thiếu phạm vi rõ hoặc ngoài mục tiêu hiện tại. |
| [#20](https://github.com/platz1de/EasyEdit/issues/20) | Mở | Đề nghị popup blockinfo, tên world/biome và số block khi chọn. | M4 · Cân nhắc hiển thị thông tin khi chọn dưới dạng tùy chọn; kiểm tra chi phí đếm. |
| [#21](https://github.com/platz1de/EasyEdit/issues/21) | Đóng | Khởi động v2 lỗi mkdir khi tạo thư mục schematics. | M1 · Main tạo thư mục đệ quy và kiểm tra lại; chưa tái hiện lỗi mkdir. |
| [#22](https://github.com/platz1de/EasyEdit/issues/22) | Đóng | Chunk chưa load gây lỗi editing thread, muốn cô lập lỗi plugin. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#23](https://github.com/platz1de/EasyEdit/issues/23) | Đóng | Rìu gỗ thường kích hoạt wand trong creative, hành vi được giải thích là chủ ý. | M4 · Đối chiếu lệnh và giao diện hiện có. |
| [#24](https://github.com/platz1de/EasyEdit/issues/24) | Mở | Đề nghị lệnh fix cho block từ Java Edition. | M6 · Hoãn //fix cho đến khi xác định được quy tắc sửa block và dữ liệu chuyển đổi. |
| [#25](https://github.com/platz1de/EasyEdit/issues/25) | Đóng | Yêu cầu hỗ trợ PM5 khi API chưa phát hành. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#26](https://github.com/platz1de/EasyEdit/issues/26) | Đóng | Smooth truy cập khóa -1 không tồn tại. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#27](https://github.com/platz1de/EasyEdit/issues/27) | Đóng | Thay chest, barrel, spawner không xóa tile cũ. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#28](https://github.com/platz1de/EasyEdit/issues/28) | Đóng | Lỗi putInt nhận array trên môi trường fork PMMP. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#29](https://github.com/platz1de/EasyEdit/pull/29) | Merge | PR thêm bản dịch Việt. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#30](https://github.com/platz1de/EasyEdit/issues/30) | Mở | Đề nghị iteminfo hiển thị ID và độ bền vật phẩm. | M4 · Iteminfo đã có trên main; độ bền tối đa nằm ngoài phạm vi PR #115. |
| [#31](https://github.com/platz1de/EasyEdit/issues/31) | Đóng | Truy cập subchunk Y âm ngoài giới hạn. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#32](https://github.com/platz1de/EasyEdit/issues/32) | Đóng | Pattern có trọng số phần trăm không áp dụng đúng. | M4 · Sửa trường hợp 0% vẫn được chọn trong `b018f0ea`; có test hồi quy. |
| [#33](https://github.com/platz1de/EasyEdit/issues/33) | Đóng | Yêu cầu bản PM 4.10, maintainer xác nhận đã tương thích lúc đó. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#34](https://github.com/platz1de/EasyEdit/issues/34) | Đóng | Nhầm //fill với //set trong vùng chọn. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#35](https://github.com/platz1de/EasyEdit/issues/35) | Đóng | Hỏi nhận tùy biến theo hợp đồng, maintainer từ chối. | M7 · Thiếu phạm vi rõ hoặc ngoài mục tiêu hiện tại. |
| [#36](https://github.com/platz1de/EasyEdit/issues/36) | Đóng | Hỏi vị trí biến trong ExtendBlockFaceTask. | M7 · Thiếu phạm vi rõ hoặc ngoài mục tiêu hiện tại. |
| [#37](https://github.com/platz1de/EasyEdit/issues/37) | Đóng | Replace lá theo ID cũ không khớp do trạng thái persistent. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#38](https://github.com/platz1de/EasyEdit/issues/38) | Đóng | Wand không đặt được pos2 qua tương tác, dự kiến sửa ở PM5. | M4 · Đối chiếu lệnh và giao diện hiện có. |
| [#39](https://github.com/platz1de/EasyEdit/issues/39) | Đóng | Server::broadcastPackets không còn tồn tại trên API mới. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#40](https://github.com/platz1de/EasyEdit/issues/40) | Đóng | Copy không tạo clipboard trên PM5 beta, người báo xác nhận đã sửa. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#41](https://github.com/platz1de/EasyEdit/issues/41) | Đóng | Lệnh up với độ cao lớn vượt world bounds gây crash. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#42](https://github.com/platz1de/EasyEdit/pull/42) | Merge | PR thêm bản dịch Indonesia. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#43](https://github.com/platz1de/EasyEdit/issues/43) | Đóng | Constructor EditThread yêu cầu ThreadedLogger nhưng nhận MainLogger. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#44](https://github.com/platz1de/EasyEdit/issues/44) | Đóng | Replace đọc HeightMapCache::ignore chưa khởi tạo. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#45](https://github.com/platz1de/EasyEdit/issues/45) | Đóng | Brush/set hiển thị block sai đến khi reconnect, nghi lệch registry. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#46](https://github.com/platz1de/EasyEdit/pull/46) | Merge | PR thêm bản dịch Nga. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#47](https://github.com/platz1de/EasyEdit/issues/47) | Đóng | Load schematic lớn báo hết buffer gần ngưỡng 131 nghìn block. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#48](https://github.com/platz1de/EasyEdit/issues/48) | Đóng | Cut/undo không chạy, thiếu log và đóng do không phản hồi. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#49](https://github.com/platz1de/EasyEdit/issues/49) | Đóng | Custom block hiển thị sai khi copy, maintainer dẫn commit đóng. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#50](https://github.com/platz1de/EasyEdit/issues/50) | Đóng | Load schematic báo hết buffer, trùng #47. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#51](https://github.com/platz1de/EasyEdit/issues/51) | Đóng | Đề nghị lệnh xóa vùng chọn. | M4 · Đối chiếu lệnh và giao diện hiện có. |
| [#52](https://github.com/platz1de/EasyEdit/pull/52) | Đóng, chưa merge | PR bản dịch Nga đóng vì đã có trên dev. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#53](https://github.com/platz1de/EasyEdit/issues/53) | Đóng | Đề nghị brush replace, maintainer chỉ cách dùng checkblock pattern. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#54](https://github.com/platz1de/EasyEdit/pull/54) | Merge | PR thêm bản dịch Tây Ban Nha. | M3 · Đối chiếu khóa và nội dung bản dịch hiện tại. |
| [#55](https://github.com/platz1de/EasyEdit/issues/55) | Đóng | Muốn tự hiện số block khi chọn hai điểm, liên quan #20. | M4 · Đối chiếu lệnh và giao diện hiện có. |
| [#56](https://github.com/platz1de/EasyEdit/issues/56) | Đóng | HeightMapCache::$ignore chưa khởi tạo, trùng #44. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#57](https://github.com/platz1de/EasyEdit/issues/57) | Đóng | Rotate không chạy với nhiều góc, thiếu chi tiết trong phần văn bản. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#58](https://github.com/platz1de/EasyEdit/issues/58) | Đóng | Crash liên quan lỗi HeightMapCache, trùng #44 theo maintainer. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#59](https://github.com/platz1de/EasyEdit/issues/59) | Đóng | Loadschematic không chạy, đóng do thiếu phản hồi. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#60](https://github.com/platz1de/EasyEdit/issues/60) | Đóng | Block tag không nhận diện gây UnsupportedBlockStateException. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#61](https://github.com/platz1de/EasyEdit/issues/61) | Đóng | Schematic hết buffer, trùng #47 theo maintainer. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#62](https://github.com/platz1de/EasyEdit/issues/62) | Đóng | Báo overlay nhưng log cho thấy HeightMapCache chưa khởi tạo. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#63](https://github.com/platz1de/EasyEdit/issues/63) | Đóng | Tag không hợp lệ gây crash, trùng #60. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#64](https://github.com/platz1de/EasyEdit/issues/64) | Đóng | Muốn dùng custom blocks từ Customies, trùng #49. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#65](https://github.com/platz1de/EasyEdit/issues/65) | Đóng | Replace với một block gây lỗi HeightMapCache, trùng #44. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#66](https://github.com/platz1de/EasyEdit/issues/66) | Đóng | PM 5.3 lỗi nâng cấp block state thiếu color, restart không giải quyết cho người báo. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#67](https://github.com/platz1de/EasyEdit/issues/67) | Đóng | Nghi undo quá nhiều bước, maintainer giải thích copy không ghi history. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#68](https://github.com/platz1de/EasyEdit/issues/68) | Đóng | Stack hướng nam truy cập chunk chưa load, maintainer dẫn bản sửa. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#69](https://github.com/platz1de/EasyEdit/issues/69) | Đóng | Schematic lớn hết buffer, maintainer dẫn commit 30756c0. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#70](https://github.com/platz1de/EasyEdit/issues/70) | Đóng | Rotate lỗi, maintainer dẫn commit d02199e và bản dev. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#71](https://github.com/platz1de/EasyEdit/issues/71) | Mở | Đề nghị brush expand, replace và smooth theo mặt trên/dưới. | M4 · Replace đã có qua checkblock; expand và smooth theo mặt cần thiết kế và kiểm thử riêng. |
| [#72](https://github.com/platz1de/EasyEdit/issues/72) | Đóng | Góp ý dùng DiskResourceProvider nội bộ, đề xuất fopen. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#73](https://github.com/platz1de/EasyEdit/issues/73) | Đóng | Muốn bỏ air khi paste, maintainer chỉ các chế độ paste. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#74](https://github.com/platz1de/EasyEdit/issues/74) | Đóng | Flip lỗi chunk chưa load, maintainer dẫn commit d02199e. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#75](https://github.com/platz1de/EasyEdit/issues/75) | Đóng | Naturalize brush ở mép khác kỳ vọng, maintainer hướng dẫn brush hình trụ. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#76](https://github.com/platz1de/EasyEdit/issues/76) | Đóng | Xung đột chữ ký getResourcePath với PluginBase. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#77](https://github.com/platz1de/EasyEdit/issues/77) | Đóng | Unknown block tag 10306, thiếu log đầy đủ, reporter nói đã sửa. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#78](https://github.com/platz1de/EasyEdit/issues/78) | Đóng | Replace lá không persistent không khớp, maintainer hướng dẫn tag/state. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#79](https://github.com/platz1de/EasyEdit/issues/79) | Đóng | Flip duyệt generator đã đóng, được tách rồi gộp theo #82. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#80](https://github.com/platz1de/EasyEdit/issues/80) | Đóng | Fork PM đổi chữ ký createBlockUpdatePackets, fork không được hỗ trợ. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#81](https://github.com/platz1de/EasyEdit/issues/81) | Đóng | Muốn mask/filter cho brush, checkblock pattern đã đáp ứng một phần. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#82](https://github.com/platz1de/EasyEdit/issues/82) | Đóng | Rotate/flip selection lớn trả 0 hoặc lỗi generator, PR #91 liên quan. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#83](https://github.com/platz1de/EasyEdit/issues/83) | Mở | Muốn bỏ qua các loại block khi copy, merge chỉ giải quyết air lúc paste. | M4 · Đề xuất bộ lọc copy; //merge chỉ bỏ air khi paste. Xác định cú pháp và kiểm thử trước. |
| [#84](https://github.com/platz1de/EasyEdit/issues/84) | Mở | Đề nghị thay biome. | M6 · Gom với #119 và #141; cần lưu biome vào undo/redo và kiểm thử reload. |
| [#85](https://github.com/platz1de/EasyEdit/issues/85) | Đóng | Merge làm lá thành air theo báo cáo, thiếu xác minh. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#86](https://github.com/platz1de/EasyEdit/issues/86) | Đóng | CopyTask trả float trong khi khai báo int. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#87](https://github.com/platz1de/EasyEdit/issues/87) | Đóng | Hỏi dùng block trên tay cho set, maintainer nói đã có. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#88](https://github.com/platz1de/EasyEdit/issues/88) | Đóng | Rotate cấu trúc lớn thất bại, trùng #82. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#89](https://github.com/platz1de/EasyEdit/issues/89) | Đóng | Save slab lỗi state top_slot_bit sau thay đổi metadata 1.20.30. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#90](https://github.com/platz1de/EasyEdit/pull/90) | Đóng, chưa merge | PR sửa rotate/flip bị đóng, maintainer yêu cầu nhánh dev và dùng tab. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#91](https://github.com/platz1de/EasyEdit/pull/91) | Merge | PR sửa rotate/flip cho #82, merge vào dev. | M2 · Bản sửa rotate/flip đã merge upstream; bổ sung test trục và selection lớn. |
| [#92](https://github.com/platz1de/EasyEdit/issues/92) | Đóng | Rotate vùng lớn lỗi, trùng #82. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#93](https://github.com/platz1de/EasyEdit/issues/93) | Đóng | Đề nghị fix block khi chuyển Java/Bedrock, trùng #24. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#94](https://github.com/platz1de/EasyEdit/issues/94) | Đóng | Crash khi staff đang xây, nội dung chủ yếu là ảnh. | M2 · Kiểm tra lại luồng sửa, lịch sử và khôi phục trên world thử nghiệm. |
| [#95](https://github.com/platz1de/EasyEdit/issues/95) | Đóng | Đề nghị hỗ trợ định dạng mcstructure. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#96](https://github.com/platz1de/EasyEdit/issues/96) | Đóng | Rotate vùng lớn không được, trùng #82. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#97](https://github.com/platz1de/EasyEdit/issues/97) | Đóng | Brush chỉ ra sand do cú pháp pattern có khoảng trắng thừa. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#98](https://github.com/platz1de/EasyEdit/issues/98) | Đóng | Hỏi tạo mặt phẳng bằng fill, maintainer hướng dẫn set. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#99](https://github.com/platz1de/EasyEdit/issues/99) | Đóng | Hỏi tạo schematic, maintainer hướng dẫn save ra Sponge .schem. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#100](https://github.com/platz1de/EasyEdit/issues/100) | Đóng | NBT schematic gặp AbstractListTag chưa triển khai. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#101](https://github.com/platz1de/EasyEdit/issues/101) | Mở | Đề nghị API đơn giản để plugin khác đặt block. | M6 · Thiết kế API bất đồng bộ, quyền truy cập world và tính ổn định trước khi công bố. |
| [#102](https://github.com/platz1de/EasyEdit/issues/102) | Đóng | Crash invalid argument khi join, trùng theo maintainer, dẫn commit 7a213a3. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#103](https://github.com/platz1de/EasyEdit/pull/103) | Đóng, chưa merge | PR chặn fork PMMP, đóng không merge. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#104](https://github.com/platz1de/EasyEdit/issues/104) | Đóng | Yêu cầu sửa rotate/flip, trùng #82. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#105](https://github.com/platz1de/EasyEdit/issues/105) | Đóng | ChunkSerializer::getSubChunkCount đổi số đối số, maintainer dẫn f122535. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#106](https://github.com/platz1de/EasyEdit/pull/106) | Đóng, chưa merge | PR sửa LoaderManager bị đóng, maintainer sửa theo cách khác ở f122535. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#107](https://github.com/platz1de/EasyEdit/pull/107) | Đóng, chưa merge | PR nhánh dev sai base, báo PacketSerializerContext bị xóa. | M3 · PR đóng do sai nhánh đích; thay đổi PacketSerializerContext đã có qua #108. |
| [#108](https://github.com/platz1de/EasyEdit/pull/108) | Merge | PR loại PacketSerializerContext, merge vào dev. | M3 · Main dùng bộ mã hóa mới; kiểm tra packet bằng compatibility probe. |
| [#109](https://github.com/platz1de/EasyEdit/issues/109) | Đóng | Lỗi class/PacketSerializerContext, maintainer hướng dẫn v3.1.0. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#110](https://github.com/platz1de/EasyEdit/issues/110) | Đóng | Wand spam lỗi PacketSerializerContext, maintainer chỉ v3.1.0. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#111](https://github.com/platz1de/EasyEdit/issues/111) | Đóng | Shape nhỏ hơn khoảng 32 không sinh đúng, reporter xác nhận v3.1.0 hoạt động. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#112](https://github.com/platz1de/EasyEdit/issues/112) | Đóng | Cut/flip/paste không thấy cấu trúc, reporter xác nhận hướng flip dọc như #116. | M2 · Kiểm tra copy, biến đổi và paste qua ranh giới chunk. |
| [#113](https://github.com/platz1de/EasyEdit/issues/113) | Đóng | Yêu cầu cập nhật API, metadata release Poggit từng thiếu API version. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#114](https://github.com/platz1de/EasyEdit/pull/114) | Merge | PR thêm history-depth để giới hạn undo, 0 tắt và -1 không giới hạn. | M2 · Main có history-depth; kiểm thử giới hạn và undo/redo. |
| [#115](https://github.com/platz1de/EasyEdit/pull/115) | Merge | PR thêm iteminfo, ưu tiên NBT và ID thay cho độ bền của #30. | M4 · Main có iteminfo; có test thông tin item. |
| [#116](https://github.com/platz1de/EasyEdit/issues/116) | Mở | Flip theo trục Y không đổi dù báo thành công, đề nghị alias trục. | M2 · Kiểm thử flip trục Y với tọa độ âm, block có hướng và tile; main có logic sửa offset. |
| [#117](https://github.com/platz1de/EasyEdit/issues/117) | Đóng | Paste schematic chỉ hiện nửa cấu trúc, thiếu dữ liệu xác nhận. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#118](https://github.com/platz1de/EasyEdit/issues/118) | Mở | Undo brush làm vùng quanh hình cầu thành air ở một world, nguy cơ mất dữ liệu. | M2 · Ưu tiên kiểm thử undo brush trên bản sao world; chưa tái hiện lỗi được báo. |
| [#119](https://github.com/platz1de/EasyEdit/issues/119) | Mở | Đề nghị lệnh đổi biome. | M6 · Gom với #84 và #141; cần kiểm thử lưu, tải lại và undo biome. |
| [#120](https://github.com/platz1de/EasyEdit/issues/120) | Đóng | Save .schem làm hỏng slab và cỏ, maintainer dẫn cập nhật data 1.21. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#121](https://github.com/platz1de/EasyEdit/issues/121) | Đóng | Dùng /fill ngoài vùng chọn làm ngập map, nhầm nghĩa lệnh. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#122](https://github.com/platz1de/EasyEdit/pull/122) | Merge | PR xóa cache collision box khi inject chunk để entity di chuyển đúng. | M2 · Đường full chunk dùng World::setChunk; đường injection xóa cache collision. Commit c53c4bfd. |
| [#123](https://github.com/platz1de/EasyEdit/issues/123) | Đóng | Đề nghị replace brush, trùng #71, dùng checkblock pattern. | M4 · Đối chiếu brush và pattern hiện có trước khi mở rộng. |
| [#124](https://github.com/platz1de/EasyEdit/pull/124) | Merge | PR đồng bộ bản dịch Việt. | M3 · Bản dịch Việt có trên main. |
| [#125](https://github.com/platz1de/EasyEdit/issues/125) | Đóng | Schematic thiếu tag Width, có thể sai hoặc không hỗ trợ định dạng. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#126](https://github.com/platz1de/EasyEdit/issues/126) | Mở | WaterdogPE báo lỗi decode AvailableCommandsPacket khi chuyển server. | M7 · Cần phiên bản proxy, client và log; kiểm thử tích hợp WaterdogPE khi có môi trường. |
| [#127](https://github.com/platz1de/EasyEdit/issues/127) | Đóng | Copy gặp lỗi state translator, maintainer dẫn mapping data 1.21.60. | M2 · Kiểm tra bằng dữ liệu schematic, tile và mapping của Axolotl-PM. |
| [#128](https://github.com/platz1de/EasyEdit/pull/128) | Merge | PR thêm brush cube, pyramid, cone, torus, ellipsoid. | M4 · Các brush hình học có trên main. |
| [#129](https://github.com/platz1de/EasyEdit/issues/129) | Mở | Disconnect sau cut/paste khiến callback gửi packet cho player đã ngắt. | M2 · Main kiểm tra isConnected() trong callback teleport; cần test ngắt kết nối đúng thời điểm. |
| [#130](https://github.com/platz1de/EasyEdit/issues/130) | Mở | KaraiAntiCheat xử lý injector không hỗ trợ, gây lỗi hiển thị khi edit. | M7 · Cần môi trường KaraiAntiCheat để xác minh tương tác injector; chưa kết luận nguyên nhân. |
| [#131](https://github.com/platz1de/EasyEdit/pull/131) | Merge | PR thêm tiếng Ukraine và cập nhật tiếng Nga. | M3 · Đối chiếu bản dịch Ukraine và Nga với khóa hiện tại. |
| [#132](https://github.com/platz1de/EasyEdit/issues/132) | Mở | Flip thiếu data, maintainer nghi resources/repo chưa được clone đầy đủ. | M3 · `842fa356` sửa phiên bản dữ liệu khi offline và báo rõ file thiếu. Vẫn cần xác minh lỗi gốc. |
| [#133](https://github.com/platz1de/EasyEdit/issues/133) | Mở | Báo vanilla commands biến mất trên Bedrock Dedicated Server, nền tảng chưa xác nhận. | M7 · Chưa xác định đúng server trong báo cáo; cần phiên bản và log trước khi kết luận. |
| [#134](https://github.com/platz1de/EasyEdit/issues/134) | Mở | PM 5.34.1 làm set lỗi, PR #135 được thay bằng #136. | M3 · Main dùng bộ mã hóa hiện tại; giữ kiểm thử packet và chạy thử set trên server. |
| [#135](https://github.com/platz1de/EasyEdit/pull/135) | Đóng, chưa merge | PR cập nhật ext-encoding bị đóng do #136 thay thế. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#136](https://github.com/platz1de/EasyEdit/pull/136) | Merge | PR chuyển packet encoding sang pmmp/ext-encoding, merge dev. | M3 · Main dùng bộ mã hóa hiện tại; kiểm thử packet. |
| [#137](https://github.com/platz1de/EasyEdit/pull/137) | Merge | PR cập nhật tiếng Nhật. | M3 · Đối chiếu bản dịch Nhật với khóa hiện tại. |
| [#138](https://github.com/platz1de/EasyEdit/pull/138) | Đóng, chưa merge | PR chuyển PacketSerializer sang ByteBufferWriter, đóng không merge. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#139](https://github.com/platz1de/EasyEdit/issues/139) | Đóng | Thiếu PacketSerializer, maintainer xác định trùng #134. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#140](https://github.com/platz1de/EasyEdit/issues/140) | Đóng | Sphere bán kính nhỏ lỗi, maintainer giải thích khác biệt đường fast-set. | M4 · Đối chiếu cú pháp, dữ liệu block và hành vi lệnh hiện tại. |
| [#141](https://github.com/platz1de/EasyEdit/issues/141) | Mở | Đề nghị lệnh thay biome, cùng chủ đề #119 và #84. | M6 · Gom với #84 và #119; chưa triển khai lệnh biome. |
| [#142](https://github.com/platz1de/EasyEdit/pull/142) | Merge | PR sửa khai báo nullable ngầm bị PHP 8.4 deprecate. | M3 · Main đã khai báo nullable tường minh cho PHP 8.4. |
| [#143](https://github.com/platz1de/EasyEdit/issues/143) | Đóng | Set không chạy do PacketSerializer, maintainer nghi trùng #134. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#144](https://github.com/platz1de/EasyEdit/issues/144) | Đóng | PacketSerializer không tồn tại, trùng #134 theo maintainer. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#145](https://github.com/platz1de/EasyEdit/issues/145) | Đóng | Fork NG-PocketMine đổi chữ ký createBlockUpdatePackets, không hỗ trợ fork. | M3 · Kiểm tra trên phiên bản Axolotl-PM và PHP mục tiêu. |
| [#146](https://github.com/platz1de/EasyEdit/pull/146) | Merge | PR cập nhật CommonTypes::putBlockPosition cho Bedrock 1.26.10. | M3 · Main dùng giao thức của Axolotl-PM 5.53.0; kiểm tra bằng probe. |
| [#147](https://github.com/platz1de/EasyEdit/issues/147) | Đóng | Hỏi port sang Amsonia, maintainer đồng ý và nhắc dependency data. | M6 · Đánh giá hợp đồng API và giới hạn tích hợp. |
