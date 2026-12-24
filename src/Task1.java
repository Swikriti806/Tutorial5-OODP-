//Violating SRP
//class Car{
//	public void drive() {
//		System.out.println("The car is driving.");
//	}
//	
//	public void repair() {
//		System.out.println("The car is repairing");
//	}
//}
//public class Task1 {
//	public static void main(String[] args) {
//		
//	}
//}
//This violates SRP as the class has more than one reason to change


//So we can solve it by separating the responsibilities into diff classes.

interface Vehicle{           //Vehicle interface is defining the drive() method
	void drive();
}

class Car implements Vehicle{ //Car class implements the Vehicle interface and handles driving
	public void drive() {
		System.out.println("The car is driving");
	}
}

class Mechanic{
	public void repair (Vehicle vehicle) {
		System.out.println("Mechanic is repairing the vehicle.");
	}
}

public class Task1{
	public static void main(String[] args) {
		Car car = new Car();
		
		car.drive();
		
		Mechanic mechanic = new Mechanic();
		mechanic.repair(car);
	}
}
