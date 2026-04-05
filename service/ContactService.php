<?php
require_once __DIR__ . '/../model/ContactModel.php';
require_once __DIR__ . '/../repo/ContactRepository.php';

class ContactService {
    private ContactRepository $contactRepo;

    public function __construct($db) {
        $this->contactRepo = new ContactRepository($db);
    }

    public function submitContactMessage(array $contactData): array {
        if (empty($contactData['name']) || empty($contactData['email']) || empty($contactData['message'])) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($contactData['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address'];
        }

        if (strlen(trim($contactData['name'])) < 2) {
            return ['success' => false, 'message' => 'Name must be at least 2 characters long'];
        }

        if (strlen(trim($contactData['message'])) < 10) {
            return ['success' => false, 'message' => 'Message must be at least 10 characters long'];
        }

        $contact             = new Contact();
        $contact->name       = trim($contactData['name']);
        $contact->email      = trim($contactData['email']);
        $contact->message    = trim($contactData['message']);
        $contact->created_at = date('Y-m-d H:i:s');

        $errors = $contact->validate();
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(', ', $errors)];
        }

        $contact_id = $this->contactRepo->create($contact);

        return $contact_id
            ? ['success' => true, 'message' => "Thank you for your message! We'll get back to you soon.", 'contact_id' => $contact_id]
            : ['success' => false, 'message' => 'Failed to send message. Please try again.'];
    }

    public function getContactMessages(int $limit = 50): array {
        try {
            $messages = $this->contactRepo->getAll($limit);
            return ['success' => true, 'messages' => $messages];
        } catch (Exception $e) {
            error_log('Get contact messages error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve messages'];
        }
    }
}
?>
