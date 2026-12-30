# 🤖 Curio GPT

Curio GPT is a configurable AI assistant built on top of Laravel, designed to be easily extended and customized to fit your education needs.

It is made by the teachers of the Software Developer course at [Curio](https://www.curio.nl), and it is open source. Students, colleagues and anyone else are welcome to [help build it](#contributing).

## Getting Started

To get started with Curio GPT, follow these steps:

1. Clone the repository:

    ```bash
    git clone https://github.com/curio-team/curio-gpt
    ```

2. Navigate to the project directory:

    ```bash
    cd curio-gpt
    ```

3. Install dependencies:

    ```bash
    npm install
    composer install
    ```

4. Set up your environment variables:

    ```bash
    cp .env.example .env
    ```

    Be sure to fill at least:
    - `OPENAI_API_KEY` with your OpenAI API key.
    - `SD_CLIENT_ID` and `SD_CLIENT_SECRET` with a valid SD Client App information.

5. Generate an application key:

    ```bash
    php artisan key:generate
    ```

6. Link the storage directory:

    ```bash
    php artisan storage:link
    ```

7. Run migrations:

    ```bash
    php artisan migrate
    ```

8. Run the development server:

    ```bash
    composer dev
    ```

Access the application at `http://127.0.0.1:8000` and start configuring your AI assistant!

## Contributing

You don't need to be a teacher, or an experienced developer, to contribute.

- **Found a bug or have an idea?** [Open an issue](https://github.com/curio-team/curio-gpt/issues) and describe what you ran into or what you would like to see.
- **Want to change something yourself?** Send a pull request:

    1. [Fork the repository](https://github.com/curio-team/curio-gpt/fork) and follow [Getting Started](#getting-started) with your fork.
    2. Create a branch for your change.
    3. Make your change, and add or update a test when behaviour changes.
    4. Run the same checks that run on every pull request:

        ```bash
        composer lint
        php artisan test
        composer analyze
        composer psalm
        ```

    5. Open a pull request to `main` that explains what you changed and why.

Planning something big? Open an issue first, so we can think along before you put a lot of time into it.

## License

Curio GPT is available under the [MIT License](LICENSE).
