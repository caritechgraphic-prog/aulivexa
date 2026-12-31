/** Endereço para mostrar o vídeo na própria página, ou null se só puder ser aberto à parte. */
export function videoEmbed(value: string): string | null {
  let url: URL;
  try {
    url = new URL(value);
  } catch {
    return null;
  }
  const host = url.hostname.replace(/^(www|m)\./, "");
  const parts = url.pathname.split("/").filter(Boolean);
  let id: string | null | undefined;

  if (host === "youtu.be") id = parts[0];
  else if (host === "youtube.com") id = ["embed", "shorts", "live"].includes(parts[0]) ? parts[1] : url.searchParams.get("v");
  if (id && /^[\w-]{6,20}$/.test(id)) return `https://www.youtube-nocookie.com/embed/${id}`;

  const vimeo = host === "vimeo.com" && /^\d+$/.test(parts[0] ?? "") ? parts[0] : null;
  return vimeo ? `https://player.vimeo.com/video/${vimeo}` : null;
}
