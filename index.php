<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"/>
    <meta name="author"      content="Arthur N. Guedes"/>
    <meta name="keywords"    content="Acessibilidade,Quadrinhos,Educação,Linguagens,Aprendizado"/>
    <!meta name="viewport"    content="width=device-width, initial-scale=1.0"/>
    <meta name="description" content="Ensinando línguas com Tirinhas! Quizes para crianças aprender novas linguagens de forma divertida.">
    <link  rel="preconnect"  href="https://fonts.googleapis.com">
    <link  rel="preconnect"  href="https://fonts.gstatic.com" crossorigin>
    <link  rel="stylesheet"  href="https://fonts.googleapis.com/css2?family=Balsamiq+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap">
    <link  rel="stylesheet"  href="style.css">
    <title> Ensinando línguas com Tirinhas! </title>
    <script src="./common.js"></script>
    <script>
        var pageId = 0
        var pageCount = 0
        var langList

        function onStripKeyDown(e)
        {
            let focus = e.target;
            switch(e.key)
            {
                case "Enter":
                case "Space":   focus = document.querySelector("radio"); break;
                case "ArrowRight": goToPage(rem(pageId + 1, pageCount)); break;
                case "ArrowLeft":  goToPage(rem(pageId - 1, pageCount)); break;
                case "Home": goToPage(0); break;
                case "End":  goToPage(pageCount - 1); break;
                default: return;
            }
            e.target.focus();
            e.preventDefault();
            e.stopPropagation();
        }

        function onListboxKeyDown(e)
        {
            let options = Array.from(e.target.children);
            let selectId = options.findIndex(opt => {
                console.log(opt + " " + opt.getAttribute("aria-selected"));
                return opt.getAttribute("aria-selected") == "true";
            });
            if(selectId == -1) selectId = 0;

            let selectOpt = id => {
                options[selectId].removeAttribute("aria-selected");
                options[id].setAttribute("aria-selected", "true");
                options[id].click();
            };

            let focus = e.target;
            switch(e.key)
            {
                case "Enter":
                case "Space":
                    selectOpt(selectId);
                    if(Object.keys(langList).length == 1) onSelectLang();
                    else focus = document.getElementById("langSel");
                    break;
                case "ArrowUp":   selectOpt(rem(selectId - 1, options.length)); break;
                case "ArrowDown": selectOpt(rem(selectId + 1, options.length)); break;
                case "Home": selectOpt(0); break;
                case "End":  selectOpt(options.length - 1); break;
                default: return;
            }
            focus.focus();
            e.preventDefault();
            e.stopPropagation();
        }

        async function onSelectStrip(strip)
        {
            let data = await fetch("./" + strip);
            await updateJSONData(await data.json());

            let svg = document.querySelector("#comicStrip > svg");
            svg.setAttribute("tabindex", "-1");
            svg.style.pointerEvents = "none";
            svg.querySelectorAll("polygon")
                .forEach((p, i) => p.setAttributeNS(null, "onclick", `goToPage(${i});`));

            document.getElementById("langSelLabel").removeAttribute("hidden");
            let lang = document.getElementById("langSel");
            lang.parentNode.removeAttribute("hidden");
            lang.removeAttribute("hidden");
            lang.innerHTML = "";

            document.querySelector("main").removeAttribute("hidden");
            document.querySelector("form").setAttribute("hidden", "hidden");

            langList = {}
            jsonData.texts.forEach(function (text, i){
                Object.keys(text.answers).forEach(key => {langList[key] = key});
            });

            Object.keys(langList).forEach(key => {
                let but = document.createElement("button");
                but.addEventListener("click", onSelectLang);
                but.classList.add("comicStyle");
                but.setAttribute("role","option");
                but.setAttribute("tabindex", "-1");
                but.setAttribute("key", key);
                but.innerHTML = langcodes[key];

                lang.appendChild(but);
            });
        }

        var lang
        function onSelectLang(event)
        {
            let form = document.querySelector("form");
            
            form.removeAttribute("hidden");
            form.querySelectorAll("div").forEach(e => e.remove());
            
            event.target.setAttribute("aria-selected", "true");
            lang = event.target.getAttribute("key");
            event.target.parentNode.setAttribute("hidden", "hidden");
            document.getElementById("langSelLabel").setAttribute("hidden", "hidden");

            let svg = document.querySelector("#comicStrip > svg");
            svg.setAttribute("tabindex", "0");
            svg.style.pointerEvents = "";

            jsonData.texts.forEach(function (text, i){
                let div = document.createElement("div");
                div.setAttribute("id", `Q${i + 1}`);
                div.setAttribute("role", "tabpanel");
                div.setAttribute("aria-labelledby", `area${i}`);

                let h = document.createElement("h3");
                h.innerHTML = text.text;
                div.appendChild(h);

                let answers = text.answers[lang].slice();
                shuffleArray(answers);
                for(let j = 0; j < answers.length; j++)
                {
                    let input = document.createElement("input");
                    input.setAttribute("id", `Q${i}.${j}`)
                    input.setAttribute("type", "radio");
                    input.setAttribute("name", `Q${i + 1}`);
                    input.setAttribute("value", answers[j]);
                    input.setAttribute("required", "required");
                    input.setAttribute("oninvalid", 'openDialog("Erro", "Ainda há questões não preenchidas!");')
                    
                    let label = document.createElement("label");
                    label.appendChild(input);
                    label.insertAdjacentHTML('beforeend', `${ String.fromCharCode(97 + j)}. ${answers[j]}`);
                    label.classList.add("comicStyle");
                    setRandomComicColor(label);

                    div.appendChild(label);
                }

                form.insertBefore(div, form.querySelector("button"));
            });

            let strip = document.getElementById("comicStrip");
            strip.setAttribute("tabindex", "-1");

            goToPage(0);
        }

        function goToPage(i)
        {
            pageId = i
            document.querySelector("form > article").innerHTML = `Questão ${i + 1} de ${pageCount}`;
            document.querySelectorAll("form > div").forEach((div, i) => div.hidden = i != pageId);
            document.querySelectorAll("#comicStrip > svg > polygon")
                .forEach((a, j) => a.setAttributeNS(null, "aria-selected", j == pageId));

            new Audio("./bubble.mp3").play();
        }

        function openDialog(title, text)
        {
            let dialog = document.getElementById("resDialog");
            dialog.querySelector("h2").innerHTML = title;
            dialog.querySelector("p").innerHTML = text;
            dialog.show();
            dialog.querySelector("button").focus();
        }

        function onSubmit()
        {
            let values = Array.from((new FormData(document.querySelector('form')).values()));
            let r = 0;

            for(let i = 0; i < pageCount; i++)
                r += values[i] == jsonData.texts[i].answers[lang][0] ? 1 : 0;

            openDialog("Resultado", `${r == pageCount ? "Parabéns! " : ""}Você acertou ${r} de ${pageCount} questões!`);
        }

        function onFocusSubmit()
        {
            let keys = Array.from((new FormData(document.querySelector('form')).keys()));
            if(keys.length == pageCount)
                return;
            
            document.querySelector("svg[role='tablist']").focus();
            if(keys.includes(`Q${pageId + 1}`))
            {
                for(let i = 0; i < pageCount; i++)
                if(keys[i] == undefined || parseInt(keys[i].substr(1)) != i + 1)
                {
                    goToPage(i);
                    return;
                }
            }
            
        }
    </script>
</head>
<body>
    <?php
        $titles = [];
        foreach(scandir('./') as $tir)
            if(preg_match("/\.json/i", $tir))
            {
                $json = file_get_contents($tir);
                $obj = json_decode($json);
                $titles[$tir] = $obj->title;
            }
    ?>
    <div class="grid">
        <header>
            <h1 class="comicStyle">Ensinando línguas com Tirinhas!</h1>
        </header>
        <nav>
            <h2 id="stripListboxLabel" class="comicStyle"> Tirinhas: </h2>
            <div id="stripListbox" aria-labelledby="stripListboxLabel" role="listbox" tabindex="0" onkeydown="onListboxKeyDown(event)">
                <?php foreach($titles as $tir => $title)
                    echo "<button type='button' onclick='onSelectStrip(\"$tir\")' class='comicStyle' aria-label='$title' role='option' tabindex='-1'>$title</button>"; ?>
            </div>
            <a href="./maker/index.html" class="comicStyle">Criar sua tirinha</a>
        </nav>
        <main hidden>
            <figure id="comicStrip" onkeydown="onStripKeyDown(event);"></figure>
            <h2 id="langSelLabel" class="comicStyle"> Línguas: </h2>
            <div id="langSel" aria-labelledby="langSelLabel" role="listbox" tabindex="0" onkeydown="onListboxKeyDown(event)">
            </div>

            <form action="javascript:onSubmit()" method="post" hidden>
                <article class="comicStyle"></article>
                <button class="comicStyle" type="submit"> Enviar </button>
            </form>
        </main>
    </div>
    <dialog id="resDialog" class="comicStyle">
        <h2>Isto é um Popup!</h2>
        <p></p>
        <button class="comicStyle" tabindex="0" onclick="document.querySelector('#resDialog').close()" autofocus> OK </button>
    </dialog>
</body>
</html>