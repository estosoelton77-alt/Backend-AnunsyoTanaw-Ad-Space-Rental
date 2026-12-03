<!-- Document this section. -->
# Activity #2: Your First Push to dev

<!-- Explain the project or usage. -->
**Deadline:** Wednesday, November 11, 11:59 PM · **Individual** · **20 points**

<!-- Document this section. -->
## Why GitHub

<!-- Explain the project or usage. -->
You already know why I asked for your GitHub username: so we can work together like a real software team.
<!-- Explain the project or usage. -->
From now on, you push all your work and progress to this **private repository**. I'm the **Project Manager**,
<!-- Explain the project or usage. -->
you're the **Developer**. I created the repo; you work in it.

<!-- Explain the project or usage. -->
Each of you has your **own assigned system**, explained in **PROJECT.md**. Everyone builds with the same tools:

<!-- Explain a project requirement or step. -->
- **React (Vite)** for the frontend: the pages people see and click
<!-- Explain a project requirement or step. -->
- **PHP API** for the backend: the logic and the rules
<!-- Explain a project requirement or step. -->
- **MySQL through XAMPP** for the database: where your data is saved

<!-- Explain the project or usage. -->
Same tools, different system for each of you.

<!-- Document this section. -->
## What you'll do

<!-- Explain the project or usage. -->
Copy this repository to your laptop, create **README.md** with your system's requirements, and send it back to
<!-- Explain the project or usage. -->
GitHub on the `dev` branch. This is the loop you'll repeat until your system is done:
<!-- Explain the project or usage. -->
**clone once, then edit → commit → push to `dev`**.

<!-- Explain the project or usage. -->
You need **Git**, **VS Code** and **XAMPP** on your laptop, and my invitation to this repo **accepted**.

<!-- Document this section. -->
## Steps

<!-- Document this section. -->
### 1. Tell Git who you are (first time only)

<!-- Explain the project or usage. -->
In VS Code: **Terminal → New Terminal**, then run with your own details:

<!-- Explain the project or usage. -->
```
<!-- Explain the project or usage. -->
git config --global user.name "Juan Dela Cruz"
<!-- Explain the project or usage. -->
git config --global user.email "the-email-of-your-github-account@example.com"
<!-- Explain the project or usage. -->
```

<!-- Explain the project or usage. -->
Use the **same email as your GitHub account**, so your commits show under your username.

<!-- Document this section. -->
### 2. Clone this repository and switch to dev

<!-- Explain the project or usage. -->
Clone it into XAMPP's **htdocs** folder, so you can keep working on it there for your project.
<!-- Explain the project or usage. -->
Go to htdocs first, then run (use your own repository name, shown at the top of this page):

<!-- Explain the project or usage. -->
```
<!-- Explain the project or usage. -->
cd C:\xampp\htdocs
<!-- Explain the project or usage. -->
git clone https://github.com/mit-adrian/it304-3a-delacruz-juan.git
<!-- Explain the project or usage. -->
cd it304-3a-delacruz-juan
<!-- Explain the project or usage. -->
git checkout dev
<!-- Explain the project or usage. -->
git pull
<!-- Explain the project or usage. -->
```

<!-- Explain the project or usage. -->
On a Mac, the first line is `cd /Applications/XAMPP/xamppfiles/htdocs` instead.
<!-- Explain the project or usage. -->
When Git asks you to sign in, use **your** GitHub account, the one I invited.

<!-- Document this section. -->
### 3. Open it and read PROJECT.md

<!-- Explain the project or usage. -->
```
<!-- Explain the project or usage. -->
code .
<!-- Explain the project or usage. -->
```

<!-- Explain the project or usage. -->
Read **PROJECT.md** fully: the problem, the modules, the rules and how you'll be graded.

<!-- Document this section. -->
### 4. Create README.md

<!-- Explain the project or usage. -->
In VS Code, create a new file named exactly **README.md** in the top folder of the repository, next to PROJECT.md
<!-- Explain the project or usage. -->
(not inside `api` or `frontend`). On `dev` there is no README.md yet: you're making it.
<!-- Explain the project or usage. -->
If you already see a README.md, you're still on the `main` branch: run `git checkout dev` first.
<!-- Explain the project or usage. -->
Paste this and fill in every part **in your own words**:

<!-- Explain the project or usage. -->
```
<!-- Document this section. -->
## My system: <system name from PROJECT.md>

<!-- Explain the project or usage. -->
**Developer:** <your name> (<your section>)

<!-- Document this section. -->
### The problem in my own words
<!-- Explain the project or usage. -->
2 to 4 sentences: who has the problem, what goes wrong today, and what your system will fix.

<!-- Document this section. -->
### Roles
<!-- Display project information. -->
| Role | What they can do |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| <role 1> | ... |
<!-- Display project information. -->
| <role 2> | ... |

<!-- Document this section. -->
### Resources (my database tables)
<!-- Display project information. -->
| Resource | Fields |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| <resource 1> | id, ... |
<!-- Display project information. -->
| <resource 2> | id, ... |
<!-- Display project information. -->
| <resource 3> | id, ... |

<!-- Document this section. -->
### Key feature
<!-- Explain the project or usage. -->
1 to 2 sentences: what the system computes or blocks, and why it has to be checked in PHP, not only in React.

<!-- Document this section. -->
### Rules (who can do what)
<!-- Explain a project requirement or step. -->
- <rule 1>
<!-- Explain a project requirement or step. -->
- <rule 2>
<!-- Explain a project requirement or step. -->
- <rule 3>
<!-- Explain the project or usage. -->
```

<!-- Explain the project or usage. -->
Save it (**Ctrl+S**, or **Cmd+S** on a Mac).

<!-- Document this section. -->
### 5. Commit and push to dev

<!-- Explain the project or usage. -->
```
<!-- Explain the project or usage. -->
git add README.md
<!-- Explain the project or usage. -->
git commit -m "Activity 2: system requirements"
<!-- Explain the project or usage. -->
git push
<!-- Explain the project or usage. -->
```

<!-- Explain the project or usage. -->
The last line should end with `dev -> dev`.

<!-- Document this section. -->
### 6. Check it on GitHub

<!-- Explain the project or usage. -->
Open this repository on github.com, click the branch menu (it says **main**) and choose **dev**.
<!-- Explain the project or usage. -->
You should see your README, and your commit with **your** username. If it's on `dev`, you're done.

<!-- Document this section. -->
## Rules

<!-- Explain a project requirement or step. -->
- **Clone it.** Editing on the GitHub website doesn't count.
<!-- Explain a project requirement or step. -->
- **Push to `dev` only.** `main` is protected; GitHub will refuse it.
<!-- Explain a project requirement or step. -->
- **Use your own GitHub account.** I check whose username is on the commit.
<!-- Explain a project requirement or step. -->
- **Don't delete or rename** PROJECT.md or this file.
<!-- Explain a project requirement or step. -->
- **Your own words.** Copying PROJECT.md word for word, or a classmate's README, gets no credit for that part.

<!-- Document this section. -->
## How it's graded (20 points)

<!-- Display project information. -->
| Criterion | Points |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| README.md committed on `dev`, from your own account, by Nov 11, 11:59 PM | 6 |
<!-- Display project information. -->
| Problem in your own words | 3 |
<!-- Display project information. -->
| Roles: at least 2, each with what they can do | 3 |
<!-- Display project information. -->
| Resources: at least 3, each with its fields | 4 |
<!-- Display project information. -->
| Key feature, and why it's checked in PHP | 2 |
<!-- Display project information. -->
| Rules: at least 3 "who can do what" | 2 |

<!-- Document this section. -->
## If something goes wrong

<!-- Display project information. -->
| You see | Do this |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| `Repository not found` or `403` when cloning | Accept the invitation first. If you did, Git is signed in to another GitHub account: sign out (Windows: Credential Manager → remove github.com) and clone again. |
<!-- Display project information. -->
| `Cannot find path 'C:\xampp\htdocs'` | XAMPP isn't installed, or it's in another folder. Install XAMPP, or `cd` to the htdocs folder where your XAMPP is. |
<!-- Display project information. -->
| `error: pathspec 'dev' did not match` | Run `git fetch`, then `git checkout dev` again. |
<!-- Display project information. -->
| `Author identity unknown` | Do step 1, then commit again. |
<!-- Display project information. -->
| `nothing to commit` | README.md isn't saved, or it's in the wrong folder. Save it next to PROJECT.md, then `git add` and commit again. |
<!-- Display project information. -->
| A README.md is already there before you create one | You're on `main`. Run `git checkout dev`; it disappears, then create yours. |
<!-- Display project information. -->
| `rejected ... main` or `protected branch` | You're on `main`. Run `git checkout dev`, then push. |
<!-- Display project information. -->
| `rejected ... fetch first` | Run `git pull`, then `git push` again. |
<!-- Display project information. -->
| Your commit shows a name with no profile picture | Your Git email isn't your GitHub email. Fix step 1; your next commit will show correctly. |

<!-- Explain the project or usage. -->
Still stuck? Send me a screenshot of the full terminal message, not just the last line.


