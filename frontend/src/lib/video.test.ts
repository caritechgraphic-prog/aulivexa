import { expect, it } from "vitest";
import { videoEmbed } from "./video";

it("reconhece vídeos do YouTube e do Vimeo", () => {
  const youtube = "https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ";
  for (const url of ["https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3", "https://youtu.be/dQw4w9WgXcQ?si=x", "https://m.youtube.com/shorts/dQw4w9WgXcQ"]) {
    expect(videoEmbed(url)).toBe(youtube);
  }
  expect(videoEmbed("https://vimeo.com/76979871")).toBe("https://player.vimeo.com/video/76979871");
});

it("não incorpora outros endereços", () => {
  for (const url of ["https://exemplo.com/video.mp4", "https://youtube.com.mau.test/watch?v=dQw4w9WgXcQ", "https://youtube.com/", "texto"]) {
    expect(videoEmbed(url)).toBeNull();
  }
});
