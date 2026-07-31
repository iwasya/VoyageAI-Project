# Database Design

## users
- id
- name
- email
- password

## trips
- id
- user_id
- destination
- budget
- duration
- start_date
- end_date

## itinerary_days
- id
- trip_id
- day

## itinerary_items
- id
- itinerary_day_id
- title
- location
- start_time
- end_time

## expenses
- id
- trip_id
- category
- amount
