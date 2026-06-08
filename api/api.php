<?php
// Simple Event Registration System API
// This file handles all API operations

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Data file path
$dataFile = '../data.json';

// Function to read data from JSON file
function readData() {
    global $dataFile;
    if (!file_exists($dataFile)) {
        return ['events' => [], 'registrations' => []];
    }
    $content = file_get_contents($dataFile);
    return json_decode($content, true) ?: ['events' => [], 'registrations' => []];
}

// Function to write data to JSON file
function writeData($data) {
    global $dataFile;
    // Use file locking to prevent race conditions
    $fp = fopen($dataFile, 'c+');
    if (flock($fp, LOCK_EX)) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

// Function to generate unique ID
function generateId() {
    return uniqid();
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

// Response array
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        case 'create_event':
            if ($method !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            $eventName = trim($input['event_name'] ?? '');
            $totalSeats = intval($input['total_seats'] ?? 0);
            $eventDate = $input['event_date'] ?? '';
            
            // Validation
            if (empty($eventName)) {
                throw new Exception('Event name is required');
            }
            if ($totalSeats <= 0) {
                throw new Exception('Total seats must be greater than 0');
            }
            if (empty($eventDate)) {
                throw new Exception('Event date is required');
            }
            
            // Check if event date is in the future
            $eventTimestamp = strtotime($eventDate);
            $currentTimestamp = time();
            if ($eventTimestamp <= $currentTimestamp) {
                throw new Exception('Event date must be in the future');
            }
            
            // Check if event name already exists
            $data = readData();
            foreach ($data['events'] as $event) {
                if (strtolower($event['name']) === strtolower($eventName)) {
                    throw new Exception('Event name must be unique');
                }
            }
            
            // Create event
            $newEvent = [
                'id' => generateId(),
                'name' => $eventName,
                'total_seats' => $totalSeats,
                'event_date' => $eventDate,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $data['events'][] = $newEvent;
            writeData($data);
            
            $response['success'] = true;
            $response['message'] = 'Event created successfully';
            $response['data'] = $newEvent;
            break;
            
        case 'register':
            if ($method !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            $userName = trim($input['user_name'] ?? '');
            $eventId = $input['event_id'] ?? '';
            
            // Validation
            if (empty($userName)) {
                throw new Exception('User name is required');
            }
            if (empty($eventId)) {
                throw new Exception('Event ID is required');
            }
            
            // Read data with lock to prevent race conditions
            $data = readData();
            
            // Find the event
            $eventIndex = -1;
            $event = null;
            foreach ($data['events'] as $index => $e) {
                if ($e['id'] === $eventId) {
                    $eventIndex = $index;
                    $event = $e;
                    break;
                }
            }
            
            if (!$event) {
                throw new Exception('Event not found');
            }
            
            // Count current registrations for this event
            $registrationCount = 0;
            foreach ($data['registrations'] as $reg) {
                if ($reg['event_id'] === $eventId && $reg['status'] === 'active') {
                    $registrationCount++;
                }
            }
            
            // Check if event is full
            if ($registrationCount >= $event['total_seats']) {
                throw new Exception('Event is full');
            }
            
            // Check if user is already registered for this event
            foreach ($data['registrations'] as $reg) {
                if ($reg['event_id'] === $eventId && 
                    strtolower($reg['user_name']) === strtolower($userName) && 
                    $reg['status'] === 'active') {
                    throw new Exception('User is already registered for this event');
                }
            }
            
            // Create registration
            $newRegistration = [
                'id' => generateId(),
                'user_name' => $userName,
                'event_id' => $eventId,
                'status' => 'active',
                'registered_at' => date('Y-m-d H:i:s')
            ];
            
            $data['registrations'][] = $newRegistration;
            writeData($data);
            
            $response['success'] = true;
            $response['message'] = 'Registration successful';
            $response['data'] = $newRegistration;
            break;
            
        case 'view_events':
            if ($method !== 'GET') {
                throw new Exception('Method not allowed');
            }
            
            $data = readData();
            $sortBy = $_GET['sort'] ?? 'date';
            $filterUpcoming = isset($_GET['upcoming']) && $_GET['upcoming'] === 'true';
            
            $events = [];
            $currentTimestamp = time();
            
            foreach ($data['events'] as $event) {
                // Filter upcoming events if requested
                if ($filterUpcoming) {
                    $eventTimestamp = strtotime($event['event_date']);
                    if ($eventTimestamp <= $currentTimestamp) {
                        continue;
                    }
                }
                
                // Count registrations
                $registrationCount = 0;
                foreach ($data['registrations'] as $reg) {
                    if ($reg['event_id'] === $event['id'] && $reg['status'] === 'active') {
                        $registrationCount++;
                    }
                }
                
                $events[] = [
                    'id' => $event['id'],
                    'name' => $event['name'],
                    'total_seats' => $event['total_seats'],
                    'available_seats' => $event['total_seats'] - $registrationCount,
                    'total_registrations' => $registrationCount,
                    'event_date' => $event['event_date']
                ];
            }
            
            // Sort events
            if ($sortBy === 'date') {
                usort($events, function($a, $b) {
                    return strtotime($a['event_date']) - strtotime($b['event_date']);
                });
            }
            
            $response['success'] = true;
            $response['message'] = 'Events retrieved successfully';
            $response['data'] = $events;
            break;
            
        case 'cancel_registration':
            if ($method !== 'POST') {
                throw new Exception('Method not allowed');
            }
            
            $registrationId = $input['registration_id'] ?? '';
            
            if (empty($registrationId)) {
                throw new Exception('Registration ID is required');
            }
            
            $data = readData();
            
            // Find and update registration
            $found = false;
            foreach ($data['registrations'] as &$reg) {
                if ($reg['id'] === $registrationId) {
                    if ($reg['status'] === 'cancelled') {
                        throw new Exception('Registration is already cancelled');
                    }
                    $reg['status'] = 'cancelled';
                    $reg['cancelled_at'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                throw new Exception('Registration not found');
            }
            
            writeData($data);
            
            $response['success'] = true;
            $response['message'] = 'Registration cancelled successfully';
            break;
            
        case 'get_registrations':
            if ($method !== 'GET') {
                throw new Exception('Method not allowed');
            }
            
            $eventId = $_GET['event_id'] ?? '';
            
            $data = readData();
            $registrations = [];
            
            foreach ($data['registrations'] as $reg) {
                if ($reg['event_id'] === $eventId && $reg['status'] === 'active') {
                    $registrations[] = $reg;
                }
            }
            
            $response['success'] = true;
            $response['message'] = 'Registrations retrieved successfully';
            $response['data'] = $registrations;
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
