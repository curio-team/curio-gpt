<?php

return [
    'title' => 'Privacy policy',

    'body' => <<<'MARKDOWN'
CurioGPT is an app by the Software Developer course at Curio. This page explains which of your data CurioGPT keeps, who can see it and what is sent to OpenAI.

This page only covers CurioGPT. Read how Curio handles your data in general at [curio.nl/privacy](https://www.curio.nl/privacy) (in Dutch).

## The essentials

- We store every message you send, and the assistant's replies.
- Teachers can read all your conversations.
- Your messages are sent to OpenAI, the company behind the AI models we use.
- So do not put personal or sensitive information in a chat. Think of passwords, addresses, medical information or other people's data.

## What we keep

- **Your account:** your user ID, name, email address and whether you are a student, teacher or administrator. We receive this from the course's login system when you log in. We also request your groups there, to determine which assistants you can use.
- **Your conversations:** all your messages, the replies, the title of the conversation, the assistant you used and the date and time. If you edit a message, the original conversation is kept as well.
- **Your usage:** which AI model you use and how many tokens that takes.
- **Observations:** notable moments from your conversations, if the teacher turned on monitoring for an assistant. How that works is explained below.
- **Technical data:** when something goes wrong, we record the error so we can fix the problem. This can include your user ID.

## What we use this for

- To make CurioGPT work, for example so you can continue an earlier conversation.
- To support you: teachers can see where you get stuck or which good questions you ask.
- To recognise misuse and keep an eye on costs.
- To fix errors.

## Who can see your conversations

All teachers and administrators in CurioGPT can read and search all conversations. They see your name with them. They can also see how much you use CurioGPT. Other students cannot see your conversations.

Sometimes you can no longer see a conversation yourself, because a teacher turned off or revoked the history of an assistant. Teachers can still read that conversation.

### Monitoring

A teacher can turn on monitoring for an assistant. An AI model from OpenAI then assesses every message you send to that assistant, following the teacher's instructions. If the model finds a message notable, CurioGPT stores an observation about it for the teachers.

AI can be wrong. CurioGPT itself makes no decisions about you based on observations.

## What is sent to OpenAI

For every reply, CurioGPT sends this data to OpenAI:

- your message and the earlier messages in the same conversation;
- the instructions and documents the teacher added to the assistant.

Your message is also sent to OpenAI to create the title of a new conversation, and for monitoring.

CurioGPT does not send your name, email address or user ID along. If your message contains personal data, OpenAI does receive that.

OpenAI is an American company, so your messages may be processed outside the European Union. [According to OpenAI](https://developers.openai.com/api/docs/guides/your-data), data received through this connection is not used to train models by default, and messages and replies are kept for up to 30 days by default. Teachers' documents stay with OpenAI until they are deleted.

## How long we keep data

CurioGPT does not currently delete accounts, conversations and observations automatically. You cannot delete a conversation yourself either. Do you want us to delete data about you? Send an email to [privacy@curio.nl](mailto:privacy@curio.nl).

## Cookies and fonts

CurioGPT only uses cookies that are needed to keep you logged in and to secure the app. Your browser also remembers which AI model you chose last. We do not use cookies for advertising or to track you.

We load the fonts from [Bunny Fonts](https://fonts.bunny.net/about), a European service. Your browser connects to their servers for this, and they receive your IP address when it does. Bunny Fonts says it does not collect data or logs.

## Your rights

Read about your privacy rights and who to contact about them at [curio.nl/privacy](https://www.curio.nl/privacy) (in Dutch).

## Changes

When CurioGPT changes, this privacy policy may change too. The latest version is always on this page.

Last updated on 30 December 2026.
MARKDOWN,
];
