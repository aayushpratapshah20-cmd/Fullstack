# EduSphere — Student Learning Hub

A responsive Student Learning Resource Platform built with HTML5 and CSS3 only.

## Run locally
1. Extract the project folder.
2. Open `index.html` in a browser, or use VS Code Live Server.
3. Internet access is needed for the remote Google Font, Unsplash images, and sample media URLs.

## Customize
- Edit page content in `index.html`.
- Change colors, spacing and layouts in `style.css` (see `:root` variables).
- Replace the sample video and audio source URLs with your own learning media.
- Replace remote image URLs with local images if you prefer offline use.

## Workshop requirements included
- Semantic `header`, `nav`, `main`, `section`, `article`, `aside`, `footer`, `figure`, `figcaption`
- Multiple images with meaningful alt text
- HTML5 video and audio with controls
- Flexbox and CSS Grid
- Responsive media queries for desktop, tablet and mobile

## Deploy to BIC student server
Open Command Prompt or PowerShell in the folder containing `index.html` and `style.css`, then run:

```bash
scp -P 50222 -r . YOUR_USERNAME@fullstack.bicnepal.edu.np:~/workshops/week1/
```

Replace `YOUR_USERNAME` with your actual BIC server username. If prompted, confirm the host key and enter your server password. Follow the official student guide for account and server details:
https://fullstack.bicnepal.edu.np/guide
