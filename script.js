document.querySelectorAll(".circle").forEach((button) => {
    button.addEventListener("click", function () {
        if (gameExpired || this.disabled) {
            return;
        }

        const number = this.getAttribute("data-number");
        const circle = this;

        fetch("save_selection.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "number=" + encodeURIComponent(number)
        })
            .then((response) => response.json())
            .then((data) => {
                if (data.status === "success") {
                    if (data.action === "blocked") {
                        circle.classList.add("selected");
                        circle.style.backgroundColor = userColor;
                        circle.style.color = "#fff";
                    } else {
                        circle.classList.remove("selected");
                        circle.style.backgroundColor = "#fff";
                        circle.style.color = "#333";
                    }

                    document.getElementById("selectedCount").innerText = data.selected_count;
                }

                if (data.status === "limit") {
                    alert("You can block maximum 5 numbers only.");
                }

                if (data.status === "expired") {
                    alert("Game time is over.");
                    window.location.href = submissionsUrl;
                }
            })
            .catch(() => {
                alert("Unable to save your selection. Please try again.");
            });
    });
});

const timerElement = document.getElementById("timer");

if (timerElement) {
    let timeLeft = parseInt(timerElement.innerText, 10);

    const renderTimer = () => {
        timerElement.innerText = timeLeft + " seconds";
    };

    renderTimer();

    const timer = setInterval(() => {
        timeLeft--;

        if (timeLeft <= 0) {
            clearInterval(timer);
            alert("Game time is over.");
            window.location.href = submissionsUrl;
            return;
        }

        renderTimer();
    }, 1000);
}
