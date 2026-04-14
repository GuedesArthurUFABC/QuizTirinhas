var pageId
var jsonData
var stripWid = 0
var stripHei = 0
var pageCount = 0

const langcodes =
{
    "pt-BR":  "Português",
    "sgn-BR": "LIBRAS",
    "en-US":  "Inglês",
    "ja-JP":  "Japonês",
    "es-ES":  "Espanhol",
    "libras": "LIBRAS"
};

const comicColors = [
    "#fff79a",
    "#f8c2d9",
    "lightblue"
];

var inc = Math.floor(Math.random() * comicColors.length);

function setRandomComicColor(e)
{
    e.style["background-color"] = comicColors[inc % comicColors.length];
    inc++;
}
document.addEventListener("DOMContentLoaded", () =>
{
    document.querySelectorAll(".comicStyle").forEach((e, i) => {
        setRandomComicColor(e)
        e.style["transform"] = `rotate(${Math.random() * 2 - 1}deg)`;
    });
});

async function updateJSONData(data, imgblob)
{
    jsonData = data;
    pageId = 0;
    pageCount = jsonData.texts.length;

    if(!imgblob && !jsonData.img)
        return;

    let strip = document.getElementById("comicStrip");
    strip.textContent = "";

    let stripImg = document.createElement("img");
    stripImg.src = imgblob ?? jsonData.img;
    strip.appendChild(stripImg);

    var img = new Image();
    img.src = stripImg.src;
    await img.decode();
    console.log(img)
    stripWid = 537.767;
    stripHei = 537.767 * img.height / img.width;

    let svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    svg.setAttributeNS(null, "role", "tablist");
    svg.setAttributeNS(null, "width", stripWid);
    svg.setAttributeNS(null, "height",stripHei);
    svg.setAttributeNS(null, "tabindex", 0);

    jsonData.texts.forEach((text, i) => {
        let poly = document.createElementNS("http://www.w3.org/2000/svg", "polygon");
        poly.setAttributeNS(null, "role", "tab");
        poly.setAttributeNS(null, "id", `area${i}`);
        poly.setAttributeNS(null, "aria-controls", `Q${i + 1}`);
        poly.setAttributeNS(null, "tabindex", -1);
        poly.setAttributeNS(null, "points", text.coords);
        poly.setAttributeNS(null, "aria-label", `Questão ${i + 1} - ${text.text}`);
        poly.setAttributeNS(null, "alt", `Questão ${i + 1} - ${text.text}`);

        svg.appendChild(poly)
    });

    strip.appendChild(svg);

    let cap = document.createElement("figcaption");
    cap.innerHTML = `<h2><i>${jsonData.title}</i>, por ${jsonData.author}</h2>`;
    cap.classList.add("comicStyle");
    strip.appendChild(cap);
}

function shuffleArray(arr) {
    for (var i = arr.length - 1; i > 0; i--) {
        var j = Math.floor(Math.random() * (i + 1));
        var temp = arr[i];
        arr[i] = arr[j];
        arr[j] = temp;
    }
}

function rem(x, mod){ return ((x % mod) + mod) % mod; }