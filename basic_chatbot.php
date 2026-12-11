<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TechNova Chatbot</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
        }

        .chat-container {
            width: 100%;
            max-width: 450px;
            height: 650px;
            max-height: 90vh;
            margin: 30px auto;
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: #172554;
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-header h2 {
            margin: 0 0 6px;
            font-size: 21px;
        }

        .chat-header p {
            margin: 0;
            font-size: 12px;
            color: #dbeafe;
        }

        .online-dot {
            color: #4ade80;
        }

        .clear-btn {
            border: 1px solid #64748b;
            background: transparent;
            color: white;
            padding: 8px 10px;
            border-radius: 7px;
            cursor: pointer;
        }

        .chat-messages {
            flex: 1;
            padding: 18px;
            overflow-y: auto;
            background: #f8fafc;
        }

        .message {
            display: flex;
            margin-bottom: 15px;
        }

        .message.user {
            justify-content: flex-end;
        }

        .bubble {
            max-width: 82%;
            padding: 12px 14px;
            border-radius: 14px;
            font-size: 14px;
            line-height: 1.5;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .message.bot .bubble {
            background: white;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
        }

        .message.user .bubble {
            background: #2563eb;
            color: white;
            border-bottom-right-radius: 4px;
        }

        .quick-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            padding: 0 15px 12px;
            background: #f8fafc;
        }

        .quick-buttons button {
            background: white;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            padding: 8px 12px;
            border-radius: 20px;
            cursor: pointer;
        }

        .quick-buttons button:hover {
            background: #dbeafe;
        }

        .chat-input-area {
            display: flex;
            gap: 10px;
            padding: 15px;
            border-top: 1px solid #e2e8f0;
            background: white;
        }

        .chat-input-area input {
            flex: 1;
            min-width: 0;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
        }

        .chat-input-area input:focus {
            border-color: #2563eb;
        }

        .send-btn {
            border: none;
            background: #2563eb;
            color: white;
            padding: 0 18px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
        }

        .send-btn:hover {
            background: #1d4ed8;
        }

        @media (max-width: 500px) {
            .chat-container {
                margin: 0;
                max-height: 100vh;
                height: 100vh;
                border-radius: 0;
            }
        }
    </style>
</head>

<body>

<div class="chat-container">

    <div class="chat-header">
        <div>
            <h2>TechNova Assistant</h2>
            <p><span class="online-dot">●</span> Online Support</p>
        </div>

        <button class="clear-btn" id="clearChat">Clear Chat</button>
    </div>

    <div class="chat-messages" id="chatMessages"></div>

    <div class="quick-buttons">
        <button data-message="Products">Products</button>
        <button data-message="Order">My Orders</button>
        <button data-message="Payment">Payment</button>
        <button data-message="Contact">Contact</button>
    </div>

    <form class="chat-input-area" id="chatForm">
        <input
            type="text"
            id="userInput"
            placeholder="Type your message..."
            autocomplete="off"
            maxlength="500"
            required
        >

        <button type="submit" class="send-btn">Send</button>
    </form>

</div>

<script>
    const chatMessages = document.getElementById("chatMessages");
    const chatForm = document.getElementById("chatForm");
    const userInput = document.getElementById("userInput");
    const clearChat = document.getElementById("clearChat");

    function addMessage(message, sender) {
        const row = document.createElement("div");
        row.className = "message " + sender;

        const bubble = document.createElement("div");
        bubble.className = "bubble";

        // textContent prevents messages from being interpreted as HTML.
        bubble.textContent = message;

        row.appendChild(bubble);
        chatMessages.appendChild(row);

        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function getBotReply(message) {
        const text = message.toLowerCase().trim();

        if (/\b(hi|hello|hey|hii)\b/.test(text)) {
            return "Hello! Welcome to TechNova. 😊 How can I help you today?";
        }

        if (text.includes("your name") || text.includes("who are you")) {
            return "I am the TechNova Assistant. I can help you with basic shopping questions.";
        }

        if (text.includes("product") || text.includes("laptop") ||
            text.includes("mobile") || text.includes("headphone") ||
            text.includes("keyboard") || text.includes("price")) {
            return "You can explore available products and their prices on our Products page.";
        }

        if (text.includes("categor")) {
            return "Please visit the Products page to explore the available product categories.";
        }

        if (text.includes("order") || text.includes("track")) {
            return "You can check your order details from your account's My Orders page, if available.";
        }

        if (text.includes("payment") || text.includes("cash") ||
            text.includes("cod") || text.includes("qr")) {
            return "Please check the payment methods displayed on the TechNova checkout page.";
        }

        if (text.includes("deliver") || text.includes("shipping")) {
            return "Please check your order details for delivery information. For additional help, visit Customer Care.";
        }

        if (text.includes("cart") || text.includes("add to cart")) {
            return "Open the Products page, select a product, and use the Add to Cart option.";
        }

        if (text.includes("contact") || text.includes("support") ||
            text.includes("help")) {
            return "Please visit the Customer Care page on TechNova for further assistance.";
        }

        if (text.includes("thank")) {
            return "You're welcome! Thank you for shopping with TechNova. 😊";
        }

        if (/\b(bye|goodbye)\b/.test(text)) {
            return "Thank you for visiting TechNova! Have a great day. 👋";
        }

        return "Sorry, I don't understand that question yet. Please ask about products, orders, payment, delivery, cart, or contact support.";
    }

    function sendMessage(message) {
        const text = message.trim();

        if (!text) {
            return;
        }

        addMessage(text, "user");

        userInput.value = "";

        const reply = getBotReply(text);

        // Small delay to make the chat interaction feel natural.
        setTimeout(function () {
            addMessage(reply, "bot");
        }, 250);
    }

    chatForm.addEventListener("submit", function (event) {
        event.preventDefault();
        sendMessage(userInput.value);
    });

    document.querySelectorAll(".quick-buttons button").forEach(function (button) {
        button.addEventListener("click", function () {
            sendMessage(button.dataset.message);
        });
    });

    clearChat.addEventListener("click", function () {
        chatMessages.replaceChildren();
        showWelcomeMessage();
    });

    function showWelcomeMessage() {
        addMessage(
            "Hello! Welcome to TechNova. 😊\nI am your shopping assistant. Ask me about products, orders, payment, delivery, or your cart.",
            "bot"
        );
    }

    showWelcomeMessage();
</script>

</body>
</html>