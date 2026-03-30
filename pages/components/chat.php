<?php
ob_start();
date_default_timezone_set('Australia/Sydney');
include_once('header.php');
error_log("chat.php: Session user_id: " . ($_SESSION['user_id'] ?? 'Not set') . ", user_role: " . ($_SESSION['user_role'] ?? 'Not set'));

// Ensure user is authenticated before proceeding.
if (!isset($_SESSION['user_id'])) {
    error_log("chat.php: No user session, redirecting to login.php");
    header('Location: login.php');
    exit;
}

// Check if the user is assigned to the selected job's chat group
$jobID = $_GET['jobID'] ?? null;
if ($jobID && $_SESSION['user_role'] !== 'Admin') {
    require_once '../../service/ChatService.php';
    $chatService = new ChatService();
    if (!$chatService->checkChatGroupMembership($jobID, $_SESSION['user_id'])) {
        error_log("chat.php: User {$_SESSION['user_id']} not authorized to access chat for jobID $jobID");
        header('Location: dashboard.php?error=unauthorized');
        exit;
    }
}
?>

    <link href="../../dist/css/chat.css?v=<?php echo filemtime('../../dist/css/chat.css'); ?>" rel="stylesheet"/>
    <style>
        .chat-item {
            margin-bottom: 5px;
            position: relative;
        }
        .chat-bubble {
            padding: 8px 12px;
        }
        .chat-bubble-body p {
            margin-bottom: 0;
            line-height: 1.3;
        }
        .chat-image-wrapper {
            margin-top: 5px !important;
            margin-bottom: 5px !important;
        }
        .chat-item .col-auto {
            padding-top: 0;
            padding-bottom: 0;
        }
        .chat-bubbles {
            padding-top: 5px;
            padding-bottom: 5px;
        }
        .chat-bubble-footer {
            font-size: 0.7em;
            color: #888;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            margin-top: 5px;
        }
        .read-receipt {
            font-size: 2em;
            line-height: 1;
            letter-spacing: -0.05em;
            color: #6c757d;
            display: inline-flex;
            align-items: center;
        }
        .read-receipt.all-read {
            color: #c42020;
        }
        .message-info-button, .reply-button {
            cursor: pointer;
            color: #6c757d;
            margin-left: 8px;
            font-size: 0.9em;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .chat-item:hover .message-info-button, .chat-item:hover .reply-button {
            opacity: 1;
        }
        .message-info-button:hover, .reply-button:hover {
            color: #c42020;
        }
        .reply-preview {
            background: #b7bbc1;
            padding: 8px;
            border-left: 3px solid #c42020;
            margin-bottom: 8px;
            font-size: 0.9em;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }
        .reply-preview:hover {
            background: #a0a4aa;
        }
        .reply-preview-header {
            font-weight: bold;
            color: #333;
        }
        .reply-preview-content {
            color: #0c0a0a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        #replyContainer {
            display: none;
            background: rgba(243, 150, 150, 0.33);
            padding: 10px;
            border-top: 1px solid rgba(243, 150, 150, 0.33);
            margin-bottom: 10px;
        }
        #replyPreview {
            background: #b7bbc1;
            padding: 8px;
            border-left: 3px solid #c42020;
            margin-bottom: 8px;
            font-size: 0.9em;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        #cancelReplyButton {
            cursor: pointer;
            color: #ffffff;
            font-size: 0.9em;
        }
        .chat-bubble.highlight-message {
            background-color: rgba(126, 125, 125, 0.75);
            transition: background-color 1s ease;
        }

        /* NEW: Scrollable left chat list panel */
        .left-chat-scroll {
            height: 65vh;              /* match the chat height on the right */
            overflow-y: auto;          /* enable vertical scrolling */
            overflow-x: hidden;        /* hide horizontal scroll */
            -webkit-overflow-scrolling: touch; /* smoother scrolling on iOS */
        }
    </style>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/fslightbox/3.4.1/fslightbox.min.js" integrity="sha512-5GqL1r8+kvq5M+yOh0tUNSxg22L3Q29I9ak5sWJOUfD1A9R_ePnp27Ac/u2Q9x9iHhP0IBUiPpiE1PStD0eEew==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <h2 class="page-title">
                            Job Chat
                        </h2>
                    </div>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="container-xl">
                <div class="card">
                    <div class="row g-0 flex-fill">
                        <div class="col-12 col-lg-5 col-xl-3 border-end d-flex flex-column">
                            <div class="card-header d-none d-md-block">
                                <div class="input-icon">
                                    <span class="input-icon-addon">
                                    </span>
                                    <input type="text" value="" class="form-control" placeholder="    Search Chats" aria-label="Search" onkeyup="filterChats(this.value)">
                                </div>
                            </div>
                            <!-- UPDATED: make the left side list scrollable with its own scrollbar -->
                            <div class="card-body p-0 flex-fill left-chat-scroll">
                                <div class="nav flex-column nav-pills" role="tablist" id="chatGroupsList">
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-7 col-xl-9 d-flex flex-column">
                            <div class="card-header">
                                <h3 class="card-title" id="chatTitle">Job Chat</h3>
                                <div class="ms-auto position-relative">
                                    <button class="btn btn-outline-primary" id="viewParticipantsButton" style="display: none;">
                                        View Participants
                                    </button>
                                </div>
                            </div>
                            <div class="card-body scrollable" id="chatContainerWrapper" style="height: 65vh;">
                                <div class="chat">
                                    <div class="chat-bubbles" id="chatContainer">
                                    </div>
                                </div>
                            </div>
                            <div id="replyContainer">
                                <div id="replyPreview"></div>
                                <button class="btn btn-sm btn-danger" id="cancelReplyButton" onclick="cancelReply()">Cancel Reply</button>
                            </div>
                            <div class="card-footer">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="chatInput" autocomplete="off" placeholder="Type message...">
                                    <span class="input-group-text">
                                        <a href="#" class="link-secondary" title="Share Location" onclick="shareLocation()">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-map-pin"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" /><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z" /></svg>
                                        </a>
                                        <a href="#" class="link-secondary ms-2" title="Attach Image" onclick="document.getElementById('imageInput').click()">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M15 7l-6.5 6.5a1.5 1.5 0 0 0 3 3l6.5 -6.5a3 3 0 0 0 -6 -6l-6.5 6.5a4.5 4.5 0 0 0 9 9l6.5 -6.5"></path></svg>
                                        </a>
                                        <input type="file" id="imageInput" style="display: none;" accept="image/*" onchange="displayImagePreview(this)">
                                    </span>
                                    <button class="btn btn-primary" onclick="sendMessage()">Send</button>
                                </div>
                                <div id="previewContainer" class="mt-2" style="display:none; align-items: center;">
                                    <span id="locationPreview" class="badge bg-blue-lt" style="display:none;"></span>
                                    <img id="imagePreview" src="" alt="Image Preview" style="display:none; max-height: 100px; border-radius: 5px;" />
                                    <button class="btn btn-sm btn-danger ms-2" onclick="clearAllPreviews()">X</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="participantsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Chat Participants</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group list-group-flush list-group-hoverable" id="participantsList">
                        <div class="list-group-item text-center text-muted">Loading participants...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal modal-blur fade" id="messageReadersModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Message Readers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group list-group-flush list-group-hoverable" id="messageReadersList">
                        <div class="list-group-item text-center text-muted">Loading readers...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn me-auto" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentJobID = null;
        let sharedLocation = null;
        let replyToMessageID = null;
        const currentUserID = "<?php echo $_SESSION['user_id'] ?? ''; ?>";
        const userRole = "<?php echo $_SESSION['user_role'] ?? ''; ?>";
        let messageObserver;
        let observedMessages = new Set();
        let lastMessageTimestamp = null;

        document.addEventListener('DOMContentLoaded', () => {
            initializeMessageObserver();
            const urlParams = new URLSearchParams(window.location.search);
            currentJobID = urlParams.get('jobID');

            loadChatGroups();
            startPollingForMessages();

            const chatTitleElement = document.getElementById('chatTitle');
            const chatContainerElement = document.getElementById('chatContainer');
            const chatFooterElement = document.querySelector('.card-footer');
            const viewParticipantsButton = document.getElementById('viewParticipantsButton');

            if (!currentJobID) {
                chatTitleElement.textContent = 'Select a Job';
                chatContainerElement.innerHTML = '<p class="text-center">Please select a Job from the list on the left to view the chat.</p>';
                chatFooterElement.style.display = 'none';
                if (viewParticipantsButton) {
                    viewParticipantsButton.style.display = 'none';
                }
            } else {
                chatTitleElement.textContent = `Job Chat - Job #${currentJobID}`;
                chatFooterElement.style.display = 'block';
                if (viewParticipantsButton) {
                    viewParticipantsButton.style.display = 'block';
                }
                loadChatMessages(true);
            }

            const chatInput = document.getElementById('chatInput');
            if (chatInput) {
                chatInput.addEventListener('keypress', function(event) {
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        sendMessage();
                    }
                });
            }

            if (viewParticipantsButton) {
                viewParticipantsButton.addEventListener('click', async () => {
                    if (!currentJobID) {
                        alert('Please select a job chat first to view participants.');
                        return;
                    }
                    const participantsListContainer = document.getElementById('participantsList');
                    participantsListContainer.innerHTML = '<div class="list-group-item text-center text-muted">Loading participants...</div>';
                    await loadParticipants(currentJobID);
                    const participantsModal = new bootstrap.Modal(document.getElementById('participantsModal'));
                    participantsModal.show();
                });
            }

            document.getElementById('participantsModal').addEventListener('show.bs.modal', async function () {
                const participantsListContainer = document.getElementById('participantsList');
                if (currentJobID) {
                    participantsListContainer.innerHTML = '<div class="list-group-item text-center text-muted">Loading participants...</div>';
                    await loadParticipants(currentJobID);
                } else {
                    participantsListContainer.innerHTML = '<div class="list-group-item text-center text-muted">No chat selected to view participants.</div>';
                }
            });

            // Add event listener for reply preview clicks
            document.getElementById('chatContainer').addEventListener('click', (event) => {
                const replyPreview = event.target.closest('.reply-preview');
                if (replyPreview && replyPreview.dataset.replyToMessageId) {
                    scrollToOriginalMessage(replyPreview.dataset.replyToMessageId);
                }
            });
        });

        function scrollToOriginalMessage(messageID) {
            const chatContainerWrapper = document.getElementById('chatContainerWrapper');
            const originalMessage = document.querySelector(`.chat-item[data-message-id="${messageID}"] .chat-bubble`);
            if (originalMessage) {
                originalMessage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                originalMessage.classList.add('highlight-message');
                setTimeout(() => {
                    originalMessage.classList.remove('highlight-message');
                }, 2000); // Remove highlight after 2 seconds
            } else {
                console.log(`Original message with ID ${messageID} not found in current view.`);
            }
        }

        function startReply(messageID, senderName, content) {
            console.log(`Starting reply to message ${messageID} by ${senderName}`);
            replyToMessageID = messageID;
            const replyPreview = document.getElementById('replyPreview');
            replyPreview.innerHTML = `
                <div>
                    <div class="reply-preview-header">${senderName}</div>
                    <div class="reply-preview-content">${content.length > 50 ? content.substring(0, 47) + '...' : content}</div>
                </div>
                <span class="icon icon-tabler icon-tabler-x" onclick="cancelReply()"></span>
            `;
            document.getElementById('replyContainer').style.display = 'block';
            document.getElementById('chatInput').focus();
        }

        function cancelReply() {
            console.log('Cancelling reply');
            replyToMessageID = null;
            document.getElementById('replyPreview').innerHTML = '';
            document.getElementById('replyContainer').style.display = 'none';
        }

        async function fetchApi(endpoint, options = {}) {
            try {
                const response = await fetch(endpoint, options);
                const text = await response.text();
                if (!response.ok) {
                    if (text.includes('Access Denied') && endpoint.includes('job_operations.php') && options.body.includes('getAllJobs')) {
                        return { success: false, jobs: [] };
                    }
                    throw new Error(`HTTP ${response.status}: ${text || 'An unknown server error occurred.'}`);
                }
                try {
                    return JSON.parse(text);
                } catch (e) {
                    return text;
                }
            } catch (error) {
                console.error('API Error:', error);
                if (!error.message.includes('Access Denied')) {
                    alert('Error communicating with server: ' + error.message);
                }
                return null;
            }
        }

        function initializeMessageObserver() {
            messageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const messageId = entry.target.dataset.messageId;
                        markMessageAsRead(messageId);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.8 });
        }

        async function markMessageAsRead(messageID) {
            if (observedMessages.has(messageID)) {
                return;
            }
            observedMessages.add(messageID);

            const formData = new FormData();
            formData.append('action', 'markAsRead');
            formData.append('messageID', messageID);

            await fetchApi(`../../operations/chat_operations.php`, {
                method: 'POST',
                body: formData
            });
        }

        async function markAllMessagesAsRead(jobID) {
            const formData = new FormData();
            formData.append('action', 'markAllAsRead');
            formData.append('jobID', jobID);

            await fetchApi(`../../operations/chat_operations.php`, {
                method: 'POST',
                body: formData
            });
        }

        async function loadChatGroups() {
            const chatGroupsList = document.getElementById('chatGroupsList');
            chatGroupsList.innerHTML = '<div class="text-center p-3">Loading chat groups...</div>';

            try {
                console.log('Fetching chat groups for userID:', currentUserID, 'role:', userRole);
                const endpoint = userRole === 'Admin' ? 'getAllChatGroups' : 'getChatGroups';
                const response = await fetchApi('../../operations/chat_operations.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=${endpoint}`
                });

                console.log('Chat groups response:', response);

                if (!response || !Array.isArray(response)) {
                    console.error('Invalid response:', response);
                    chatGroupsList.innerHTML = '<div class="text-center p-3">No chat groups or jobs found.</div>';
                    return;
                }

                if (response.length === 0) {
                    console.warn('No chat groups found. Fetching all jobs...');
                    const fallbackResponse = await fetchApi(`../../operations/job_operations.php?action=getAllJobs${userRole !== 'Admin' ? '&userID=' + currentUserID : ''}`);
                    console.log('Fallback jobs response:', fallbackResponse);

                    if (fallbackResponse && fallbackResponse.success && Array.isArray(fallbackResponse.jobs)) {
                        if (fallbackResponse.jobs.length === 0) {
                            chatGroupsList.innerHTML = '<div class="text-center p-3">No chat groups or jobs found.</div>';
                        } else {
                            chatGroupsList.innerHTML = fallbackResponse.jobs.map(job => {
                                const isActive = job.jobID == currentJobID;
                                const icon = `<span class="avatar"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z" /><path d="M8 7v-2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2" /><path d="M12 12l0 .01" /><path d="M3 13a20 20 0 0 0 18 0" /></svg></span>`;
                                return `
                                    <a href="#" class="nav-link text-start mw-100 p-3 ${isActive ? 'active' : ''}" data-job-id="${job.jobID}" onclick="event.preventDefault(); switchChat(${job.jobID}, '${job.title.replace(/'/g, "\\'")}')">
                                        <div class="row align-items-center flex-fill">
                                            <div class="col-auto">${icon}</div>
                                            <div class="col text-body">
                                                <div>Job #${job.jobID}: ${job.title}<span class="unread-indicator" data-unread-count="0" style="display: none;"></span></div>
                                                <div class="text-secondary text-truncate w-100" id="last-message-${job.jobID}">Click to view chat...</div>
                                            </div>
                                        </div>
                                    </a>`;
                            }).join('');
                        }
                    } else {
                        chatGroupsList.innerHTML = '<div class="text-center p-3">No chat groups or jobs found.</div>';
                    }
                    return;
                }

                chatGroupsList.innerHTML = response.map(group => {
                    const isActive = group.jobID == currentJobID;
                    const unreadCount = group.unreadCount || 0;
                    const showIndicator = unreadCount > 0 && !isActive ? '' : 'style="display: none;"';
                    const icon = `<span class="avatar"><svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M3 7m0 2a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v9a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2z" /><path d="M8 7v-2a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v2" /><path d="M12 12l0 .01" /><path d="M3 13a20 20 0 0 0 18 0" /></svg></span>`;
                    return `
                        <a href="#" class="nav-link text-start mw-100 p-3 ${isActive ? 'active' : ''}" data-job-id="${group.jobID}" onclick="event.preventDefault(); switchChat(${group.jobID}, '${group.groupName.replace(/'/g, "\\'")}')">
                            <div class="row align-items-center flex-fill">
                                <div class="col-auto">${icon}</div>
                                <div class="col text-body">
                                    <div>Job #${group.jobID}: ${group.groupName.replace(/^Chat for /, '')}<span class="unread-indicator" data-unread-count="${unreadCount}" ${showIndicator}></span></div>
                                    <div class="text-secondary text-truncate w-100" id="last-message-${group.jobID}">${group.latestMessagePreview || 'No messages'}</div>
                                </div>
                            </div>
                        </a>`;
                }).join('');

                document.querySelectorAll('.unread-indicator[data-unread-count]').forEach(indicator => {
                    const unreadCount = parseInt(indicator.dataset.unreadCount, 10);
                    indicator.style.display = unreadCount > 0 ? 'inline-block' : 'none';
                });
            } catch (error) {
                console.error('Error loading chat groups:', error);
                chatGroupsList.innerHTML = '<div class="text-center p-3">No chat groups or jobs found.</div>';
            }
        }

        function filterChats(query) {
            document.querySelectorAll('#chatGroupsList .nav-link').forEach(link => {
                const jobTitle = link.querySelector('.text-body > div:first-child').textContent.toLowerCase();
                link.style.display = jobTitle.includes(query.toLowerCase()) ? '' : 'none';
            });
        }

        function switchChat(jobID, jobTitle) {
            if (jobID == currentJobID) return;
            if (messageObserver) messageObserver.disconnect();
            observedMessages.clear();
            lastMessageTimestamp = null;
            cancelReply();

            currentJobID = jobID;

            const chatTitleElement = document.getElementById('chatTitle');
            const chatFooterElement = document.querySelector('.card-footer');
            const viewParticipantsButton = document.getElementById('viewParticipantsButton');

            chatTitleElement.textContent = `Job Chat - Job #${jobID}`;
            document.querySelectorAll('#chatGroupsList .nav-link').forEach(item => {
                item.classList.toggle('active', item.dataset.jobId == jobID);
                if (item.dataset.jobId == jobID) {
                    const indicator = item.querySelector('.unread-indicator');
                    if (indicator) {
                        indicator.dataset.unreadCount = '0';
                        indicator.style.display = 'none';
                    }
                }
            });

            chatFooterElement.style.display = 'block';
            if (viewParticipantsButton) {
                viewParticipantsButton.style.display = 'block';
            }
            document.getElementById('chatContainer').innerHTML = '<div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>';

            loadChatMessages(true);
            markAllMessagesAsRead(jobID);

            const projectID = new URLSearchParams(window.location.search).get('projectID') || '';
            history.pushState(null, '', `chat.php?jobID=${jobID}&projectID=${projectID}`);
        }

        async function loadChatMessages(scrollToBottom = false) {
            if (!currentJobID) return;

            const response = await fetchApi(`../../operations/chat_operations.php?action=getMessages&jobID=${currentJobID}`);
            const chatContainer = document.getElementById('chatContainer');

            if (response && Array.isArray(response)) {
                if (response.length > 0) {
                    const latestMessage = response[response.length - 1];
                    if (!lastMessageTimestamp || new Date(latestMessage.timestamp_iso || latestMessage.timestamp) > new Date(lastMessageTimestamp)) {
                        lastMessageTimestamp = latestMessage.timestamp_iso || latestMessage.timestamp;
                    }

                    chatContainer.innerHTML = response.map(msg => {
                        const isCurrentUser = msg.senderID == currentUserID;
                        const alignmentClass = isCurrentUser ? 'justify-content-end' : '';
                        const bubbleClass = isCurrentUser ? 'chat-bubble-me' : '';
                        const isNewMessage = !isCurrentUser &&
                            new Date(msg.timestamp_iso || msg.timestamp) > new Date(lastMessageTimestamp) &&
                            !(msg.readUserIDs?.split(',').includes(currentUserID));
                        const newMessageClass = isNewMessage ? 'new-message' : '';
                        const avatarUrl = msg.senderAvatarUrl || '../../static/avatars/000m.jpg';
                        const avatar = `<span class="avatar" style="background-image: url(${avatarUrl})"></span>`;

                        const readers = msg.readUserIDs ? msg.readUserIDs.split(',') : [];
                        const memberCount = parseInt(msg.memberCount, 10);
                        const readersExcludingSender = readers.filter(id => id !== currentUserID);
                        const isReadByAll = readersExcludingSender.length >= (memberCount === 1 ? 1 : memberCount - 1);

                        let readReceiptHtml = '';
                        if (isCurrentUser) {
                            const receiptClass = isReadByAll ? 'all-read' : '';
                            const displayedTime = new Date(msg.timestamp_iso || msg.timestamp).toLocaleTimeString('en-AU', { hour: '2-digit', minute: '2-digit', timeZone: 'Australia/Sydney' });
                            const readersText = msg.readUserNames ? msg.readUserNames : 'No one';
                            readReceiptHtml = `
                                <div class="chat-bubble-footer">
                                    <span class="read-receipt ${receiptClass}">✓✓</span>
                                    <span class="message-info-button" title="Message read by: ${readersText}" onclick="showMessageReaders(${msg.messageID}, ${msg.senderID})">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-info-circle"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="8.01"/><path d="M11 12h1v4h1"/></svg>
                                    </span>
                                    <span class="reply-button" title="Reply to this message" onclick="startReply(${msg.messageID}, '${msg.senderName.replace(/'/g, "\\'")}', '${(msg.content || '[Media]').replace(/'/g, "\\'").replace(/\n/g, ' ')}')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-arrow-back-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 13l-4 -4l4 -4m-4 4h10a3 3 0 0 1 0 6h-4" /></svg>
                                    </span>
                                </div>`;
                        } else {
                            readReceiptHtml = `
                                <div class="chat-bubble-footer">
                                    <span class="reply-button" title="Reply to this message" onclick="startReply(${msg.messageID}, '${msg.senderName.replace(/'/g, "\\'")}', '${(msg.content || '[Media]').replace(/'/g, "\\'").replace(/\n/g, ' ')}')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icon-tabler-arrow-back-up"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M9 13l-4 -4l4 -4m-4 4h10a3 3 0 0 1 0 6h-4" /></svg>
                                    </span>
                                </div>`;
                        }

                        let locationHtml = '';
                        if (msg.location) {
                            const [lat, lon] = msg.location.split(',');
                            locationHtml = `<p><a href="https://www.google.com/maps?q=${lat},${lon}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <svg xmlns="http://www.w3.org/2000/svg" class="icon icon-tabler icon-tabler-map-2" width="16" height="16" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 18.5l-3 -1.5l-6 3v-13l6 -3l6 3l6 -3v7.5" /><path d="M9 4v13" /><path d="M15 7v5.5" /><path d="M21.121 20.121a3 3 0 1 0 -4.242 0c.418 .419 1.125 1.045 2.121 1.879c1.051 -.89 1.759 -1.516 2.121 -1.879z" /><path d="M19 18v.01" /></svg>
                                View Location
                            </a></p>`;
                        }

                        const imageHtml = msg.image_url ?
                            `<div class="chat-image-wrapper my-2">
                                <a href="../../${msg.image_url}" data-fslightbox="chat-gallery-${currentJobID}">
                                    <img src="../../${msg.image_url}" alt="User uploaded image" class="img-fluid rounded border" style="max-height: 250px;">
                                </a>
                            </div>` : '';

                        const contentHtml = msg.content ? `<div class="chat-content"><p>${msg.content.replace(/\n/g, '<br>')}</p></div>` : '';

                        let replyHtml = '';
                        if (msg.replyToMessageID) {
                            const replyContent = msg.replyToContent ? (msg.replyToContent.length > 50 ? msg.replyToContent.substring(0, 47) + '...' : msg.replyToContent) : '[Media]';
                            replyHtml = `
                                <div class="reply-preview" data-reply-to-message-id="${msg.replyToMessageID}">
                                    <div class="reply-preview-header">${msg.replyToSenderName}</div>
                                    <div class="reply-preview-content">${replyContent}</div>
                                </div>`;
                        }

                        const displayTime = new Date(msg.timestamp_iso || msg.timestamp).toLocaleTimeString('en-AU', { hour: '2-digit', minute: '2-digit', timeZone: 'Australia/Sydney' });

                        return `
                            <div class="chat-item" data-message-id="${msg.messageID}" data-sender-id="${msg.senderID}">
                                <div class="row align-items-end ${alignmentClass}">
                                    ${!isCurrentUser ? `<div class="col-auto">${avatar}</div>` : ''}
                                    <div class="col col-lg-6">
                                        <div class="chat-bubble ${bubbleClass} ${newMessageClass}">
                                            <div class="chat-bubble-title">
                                                <div class="row">
                                                    <div class="col chat-bubble-author">${msg.senderName}</div>
                                                    <div class="col-auto chat-bubble-date">${displayTime}</div>
                                                </div>
                                            </div>
                                            <div class="chat-bubble-body">
                                                ${replyHtml}
                                                ${locationHtml}
                                                ${imageHtml}
                                                ${contentHtml}
                                            </div>
                                            ${readReceiptHtml}
                                        </div>
                                    </div>
                                    ${isCurrentUser ? `<div class="col-auto">${avatar}</div>` : ''}
                                </div>
                            </div>`;
                    }).join('');

                    if (typeof refreshFsLightbox === 'function') {
                        refreshFsLightbox();
                    }

                    document.querySelectorAll('.chat-item').forEach(item => {
                        const senderId = item.dataset.senderId;
                        const messageId = item.dataset.messageId;
                        const msgData = response.find(m => m.messageID == messageId);

                        if (msgData) {
                            const readers = msgData.readUserIDs ? msgData.readUserIDs.split(',') : [];
                            if (senderId !== currentUserID && !readers.includes(currentUserID)) {
                                if (!observedMessages.has(messageId)) {
                                    messageObserver.observe(item);
                                }
                            }
                        }
                    });

                    const lastMessage = response[response.length - 1];
                    const lastMessagePreview = document.getElementById(`last-message-${currentJobID}`);
                    if (lastMessagePreview) {
                        let previewText = lastMessage.content;
                        if (lastMessage.location) {
                            previewText = '[Location]';
                        } else if (lastMessage.image_url && !lastMessage.content) {
                            previewText = '[Image]';
                        } else if (lastMessage.replyToMessageID) {
                            previewText = '[Reply] ' + (lastMessage.content || '[Media]');
                        }
                        lastMessagePreview.textContent = previewText || 'No messages';
                    }

                    if (scrollToBottom) {
                        const chatContainerWrapper = document.getElementById('chatContainerWrapper');
                        chatContainerWrapper.scrollTop = chatContainerWrapper.scrollHeight;
                    }

                    await markAllMessagesAsRead(currentJobID);
                } else {
                    chatContainer.innerHTML = '<p class="text-center">No messages yet. Be the first to start the conversation!</p>';
                    lastMessageTimestamp = null;
                }
            } else {
                chatContainer.innerHTML = '<p class="text-center">Could not load messages.</p>';
                lastMessageTimestamp = null;
            }
        }

        async function startPollingForMessages() {
            setInterval(async () => {
                const response = await fetchApi(`../../operations/chat_operations.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=checkNewMessagesForAllGroups'
                });

                if (response && response.hasNewMessages && currentJobID) {
                    const messagesResponse = await fetchApi(`../../operations/chat_operations.php?action=getMessages&jobID=${currentJobID}`);
                    if (messagesResponse && Array.isArray(messagesResponse) && messagesResponse.length > 0) {
                        const latestMessage = messagesResponse[messagesResponse.length - 1];
                        lastMessageTimestamp = latestMessage.timestamp_iso || latestMessage.timestamp;
                        loadChatMessages(true);
                    }
                }
                await loadChatGroups();
            }, 10000);
        }

        async function showMessageReaders(messageID, senderID) {
            const readersListContainer = document.getElementById('messageReadersList');
            readersListContainer.innerHTML = '<div class="list-group-item text-center text-muted">Loading readers...</div>';

            const formData = new FormData();
            formData.append('action', 'getMessageReaders');
            formData.append('messageID', messageID);
            formData.append('senderID', senderID);

            const response = await fetchApi(`../../operations/chat_operations.php`, {
                method: 'POST',
                body: formData
            });

            if (response && response.success && Array.isArray(response.readers)) {
                if (response.readers.length === 0) {
                    readersListContainer.innerHTML = '<div class="list-group-item text-center text-muted">No one has read this message yet.</div>';
                } else {
                    readersListContainer.innerHTML = response.readers.map(reader => `
                        <div class="list-group-item">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <span class="avatar" style="background-image: url(${reader.avatarUrl})"></span>
                                </div>
                                <div class="col">
                                    <div class="text-body d-block">${reader.fullName}</div>
                                    <small class="d-block text-muted text-truncate mt-n1">Read</small>
                                </div>
                            </div>
                        </div>
                    `).join('');
                }
            } else {
                readersListContainer.innerHTML = `<div class="list-group-item text-center text-danger">Failed to load readers: ${response?.error || 'Unknown error'}</div>`;
            }

            const messageReadersModal = new bootstrap.Modal(document.getElementById('messageReadersModal'));
            messageReadersModal.show();
        }

        function shareLocation() {
            if (!navigator.geolocation) {
                alert("Geolocation is not supported by your browser.");
                return;
            }
            navigator.geolocation.getCurrentPosition(position => {
                sharedLocation = `${position.coords.latitude},${position.coords.longitude}`;
                document.getElementById('locationPreview').textContent = 'Location will be shared';
                document.getElementById('locationPreview').style.display = 'inline-block';
                document.getElementById('previewContainer').style.display = 'flex';
                document.getElementById('imagePreview').style.display = 'none';
            }, () => {
                alert("Unable to retrieve your location.");
            });
        }

        function displayImagePreview(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                    document.getElementById('previewContainer').style.display = 'flex';
                    document.getElementById('locationPreview').style.display = 'none';
                    sharedLocation = null;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function clearAllPreviews() {
            sharedLocation = null;
            document.getElementById('locationPreview').style.display = 'none';
            document.getElementById('imageInput').value = '';
            document.getElementById('imagePreview').src = '';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('previewContainer').style.display = 'none';
        }

        async function sendMessage() {
            if (!currentJobID) {
                alert('Please select a job chat first.');
                return;
            }

            const chatInput = document.getElementById('chatInput');
            const content = chatInput.value.trim();
            const imageInput = document.getElementById('imageInput');
            const formData = new FormData();

            formData.append('action', 'sendMessage');
            formData.append('jobID', currentJobID);
            formData.append('content', content);
            if (sharedLocation) {
                formData.append('location', sharedLocation);
            }
            if (imageInput.files.length > 0) {
                formData.append('image', imageInput.files[0]);
            }
            if (replyToMessageID) {
                formData.append('replyToMessageID', replyToMessageID);
                console.log(`Sending reply to message ${replyToMessageID}`);
            }

            if (!content && !sharedLocation && imageInput.files.length === 0) {
                alert('Please enter a message, share a location, or attach an image.');
                return;
            }

            try {
                const response = await fetchApi('../../operations/chat_operations.php', {
                    method: 'POST',
                    body: formData
                });

                if (response && response.success) {
                    console.log('Message sent successfully:', response);
                    chatInput.value = '';
                    clearAllPreviews();
                    cancelReply();
                    await loadChatMessages(true);
                } else {
                    console.error('Failed to send message:', response?.error);
                    alert('Failed to send message: ' + (response?.error || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error sending message:', error);
                alert('Error sending message: ' + error.message);
            }
        }

        async function loadParticipants(jobID) {
            const participantsListContainer = document.getElementById('participantsList');
            const response = await fetchApi(`../../operations/chat_operations.php?action=getParticipants&jobID=${jobID}`);

            if (response && response.success && Array.isArray(response.participants)) {
                if (response.participants.length === 0) {
                    participantsListContainer.innerHTML = '<div class="list-group-item text-center text-muted">No participants found.</div>';
                } else {
                    participantsListContainer.innerHTML = response.participants.map(participant => `
                        <div class="list-group-item">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <span class="avatar" style="background-image: url(${participant.avatarUrl})"></span>
                                </div>
                                <div class="col">
                                    <div class="text-body d-block">${participant.fullName}</div>
                                    <small class="d-block text-muted text-truncate mt-n1">${participant.email} (${participant.role})</small>
                                </div>
                                ${userRole === 'Admin' && participant.userID != currentUserID ? `
                                    <div class="col-auto">
                                        <button class="btn btn-sm btn-danger" onclick="removeParticipant(${participant.userID}, ${jobID})">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7h16" /><path d="M10 11v6" /><path d="M14 11v6" /><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12" /><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3" /></svg>
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    `).join('');
                }
            } else {
                participantsListContainer.innerHTML = `<div class="list-group-item text-center text-danger">Failed to load participants: ${response?.error || 'Unknown error'}</div>`;
            }
        }

        async function removeParticipant(userID, jobID) {
            if (!confirm('Are you sure you want to remove this user from the chat group?')) return;

            const formData = new FormData();
            formData.append('action', 'removeChatMember');
            formData.append('jobID', jobID);
            formData.append('targetUserID', userID);

            const response = await fetchApi(`../../operations/chat_operations.php`, {
                method: 'POST',
                body: formData
            });

            if (response && response.success) {
                alert('User removed successfully.');
                await loadParticipants(jobID);
            } else {
                alert('Failed to remove user: ' + (response?.error || 'Unknown error'));
            }
        }
    </script>

<?php
include_once('footer.php');
?>